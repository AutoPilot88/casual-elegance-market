<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../lib/api'
import { money } from '../lib/format'
import { track } from '../lib/analytics'
import { useCartStore } from '../stores/cart'
import { useUiStore } from '../stores/ui'
import ImageGallery from '../components/ImageGallery.vue'
import QtyStepper from '../components/QtyStepper.vue'
import SectionBadge from '../components/SectionBadge.vue'
import ProductRail from '../components/ProductRail.vue'
import ErrorState from '../components/ErrorState.vue'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const ui = useUiStore()
const product = ref(null)
const related = ref([])
const error = ref(null)
const qty = ref(1)

async function fetchData() {
  error.value = null
  try {
    const res = await api.product(route.params.slug)
    product.value = res.data
    related.value = res.related
    document.title = `${res.data.name} — ${ui.config.name}`
    track('product_view', { product_id: res.data.id })
  } catch (e) {
    error.value = e.status === 404 ? 'Товар не найден или снят с продажи' : 'Не удалось загрузить товар'
  }
}

function addToCart() {
  cart.add(product.value, qty.value)
  ui.notify('Добавлено в корзину')
  qty.value = 1
}

function buyNow() {
  cart.startBuyNow(product.value, qty.value)
  router.push({ name: 'checkout', query: { mode: 'now' } })
}
onMounted(fetchData)
</script>

<template>
  <ErrorState v-if="error" :message="error" @retry="fetchData" />

  <div v-else-if="!product" class="md:px-4 md:pt-4">
    <div class="skeleton aspect-[3/4] rounded-none md:rounded-2xl md:max-w-md" />
    <div class="p-4 space-y-2"><div class="skeleton h-6 w-3/4" /><div class="skeleton h-6 w-1/3" /></div>
  </div>

  <div v-else class="pb-36 md:pb-10">
    <div class="md:grid md:grid-cols-2 md:gap-8 md:px-4 md:pt-4">
      <ImageGallery :images="product.images" :alt="product.name" />

      <div class="px-4 pt-4 md:px-0">
        <nav v-if="product.breadcrumbs.length" class="text-xs text-muted flex flex-wrap gap-1">
          <template v-for="(b, i) in product.breadcrumbs" :key="b.slug">
            <span v-if="i">/</span>
            <RouterLink :to="`/category/${b.slug}`" class="hover:text-ink">{{ b.name }}</RouterLink>
          </template>
        </nav>
        <h1 class="font-serif text-[26px] leading-tight font-semibold mt-1">{{ product.name }}</h1>
        <div class="flex items-center gap-3 mt-2">
          <span class="text-2xl font-semibold">{{ money(product.price) }}</span>
          <SectionBadge :section="product.section" />
        </div>
        <p v-if="product.section?.slug === 'preorder'" class="text-sm text-preorder mt-2">
          Товар под заказ — менеджер уточнит сроки поставки после оформления.
        </p>

        <dl v-if="product.sizes || product.dimensions" class="mt-5 rounded-2xl bg-white border border-line divide-y divide-line text-sm">
          <div v-if="product.sizes" class="flex justify-between gap-4 px-4 py-3">
            <dt class="text-muted">Размеры</dt><dd class="text-right font-medium">{{ product.sizes }}</dd>
          </div>
          <div v-if="product.dimensions" class="flex justify-between gap-4 px-4 py-3">
            <dt class="text-muted">Габариты</dt><dd class="text-right font-medium">{{ product.dimensions }}</dd>
          </div>
        </dl>

        <!-- desktop actions -->
        <div class="hidden md:flex items-center gap-3 mt-6">
          <QtyStepper v-model="qty" />
          <button class="btn-outline flex-1" @click="addToCart">В корзину</button>
          <button class="btn-primary flex-1" @click="buyNow">Оформить сразу</button>
        </div>

        <div v-if="product.description" class="mt-6">
          <h2 class="font-semibold mb-2">Описание</h2>
          <p class="text-[15px] leading-relaxed text-ink/85 whitespace-pre-line">{{ product.description }}</p>
        </div>
      </div>
    </div>

    <section v-if="related.length" class="px-4 mt-10">
      <h2 class="h-title mb-3">Похожие товары</h2>
      <ProductRail :products="related" />
    </section>

    <!-- mobile sticky action bar -->
    <div class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-line px-3 pt-3 pb-[calc(env(safe-area-inset-bottom)+0.75rem)]">
      <div class="flex items-center gap-2">
        <QtyStepper v-model="qty" compact />
        <span class="ml-auto text-right leading-tight">
          <span class="block text-[11px] text-muted">Сумма</span>
          <span class="font-semibold">{{ money(product.price * qty) }}</span>
        </span>
      </div>
      <div class="grid grid-cols-2 gap-2 mt-2">
        <button class="btn-outline h-12 px-2" @click="addToCart">
          В корзину<span v-if="cart.qtyOf(product.id)" class="text-xs text-muted">({{ cart.qtyOf(product.id) }})</span>
        </button>
        <button class="btn-primary h-12 px-2" @click="buyNow">Оформить сразу</button>
      </div>
    </div>
  </div>
</template>
