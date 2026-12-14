import { defineStore } from 'pinia'
import { load, save } from '../lib/storage'

/** Customer contact data remembered in the browser for next orders. */
export const useCustomerStore = defineStore('customer', {
  state: () => ({ name: '', phone: '', lastOrder: null }),
  actions: {
    async hydrate() {
      Object.assign(this.$state, await load('customer', {}))
      this.$subscribe(() => save('customer', this.$state))
    },
  },
})
