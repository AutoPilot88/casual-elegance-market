import { defineStore } from 'pinia'
import { load, save } from '../lib/storage'
import { api } from '../lib/api'
import { track } from '../lib/analytics'

const MAX_QTY = 99

function snapshot(product, qty) {
  return {
    id: product.id,
    slug: product.slug,
    name: product.name,
    price: Number(product.price),
    image: product.image ?? product.images?.[0] ?? null,
    section: product.section ?? null,
    qty,
  }
}

export const useCartStore = defineStore('cart', {
  state: () => ({
    items: [],
    buyNow: null, // single item for "Оформить сразу" — does not touch the cart
    ready: false,
  }),
  getters: {
    count: (s) => s.items.reduce((n, i) => n + i.qty, 0),
    total: (s) => s.items.reduce((n, i) => n + i.qty * i.price, 0),
    qtyOf: (s) => (id) => s.items.find((i) => i.id === id)?.qty ?? 0,
  },
  actions: {
    async hydrate() {
      const data = await load('cart', {})
      this.items = Array.isArray(data.items) ? data.items : []
      this.buyNow = data.buyNow ?? null
      this.ready = true
      this.$subscribe(() => save('cart', { items: this.items, buyNow: this.buyNow }))
    },
    add(product, qty = 1) {
      const existing = this.items.find((i) => i.id === product.id)
      if (existing) existing.qty = Math.min(MAX_QTY, existing.qty + qty)
      else this.items.unshift(snapshot(product, Math.min(MAX_QTY, qty)))
      track('add_to_cart', { product_id: product.id })
    },
    setQty(id, qty) {
      const item = this.items.find((i) => i.id === id)
      if (!item) return
      if (qty <= 0) return this.remove(id)
      item.qty = Math.min(MAX_QTY, qty)
    },
    remove(id) {
      this.items = this.items.filter((i) => i.id !== id)
      track('remove_from_cart', { product_id: id })
    },
    clear() {
      this.items = []
    },
    startBuyNow(product, qty) {
      this.buyNow = snapshot(product, qty)
    },
    /** Refresh prices/names from the API; returns names of items that are no longer available. */
    async refresh(list = 'items') {
      const current = list === 'buyNow' ? (this.buyNow ? [this.buyNow] : []) : this.items
      if (!current.length) return []
      const { data } = await api.productsByIds(current.map((i) => i.id))
      const fresh = new Map(data.map((p) => [p.id, p]))
      const removed = current.filter((i) => !fresh.has(i.id)).map((i) => i.name)
      const updated = current
        .filter((i) => fresh.has(i.id))
        .map((i) => ({ ...snapshot(fresh.get(i.id), i.qty) }))
      if (list === 'buyNow') this.buyNow = updated[0] ?? null
      else this.items = updated
      return removed
    },
  },
})
