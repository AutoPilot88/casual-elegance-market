<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../lib/api'
import { useUiStore } from '../stores/ui'
import ProductGrid from '../components/ProductGrid.vue'
import GridSkeleton from '../components/GridSkeleton.vue'
import ErrorState from '../components/ErrorState.vue'
import AppIcon from '../components/AppIcon.vue'

const route = useRoute()
const router = useRouter()
const ui = useUiStore()
const category = ref(null)
const products = ref([])
const meta = ref(null)
const loading = ref(false)
const error = ref(null)
const section = computed(() => route.query.section || '')

async function fetchPage(page = 1) {
  loading.value = true
  error.value = null
  try {
    const res = await api.category(route.params.slug, page, section.value)
    category.value = res.category
    products.value = page === 1 ? res.products : [...products.value, ...res.products]
    meta.value = res.meta
  } catch (e) {
    error.value = e.status === 404 ? 'Категория не найдена' : 'Не удалось загрузить товары'
  } finally {
    loading.value = false
  }
}

function setSection(slug) {
  router.replace({ query: slug ? { section: slug } : {} }).then(() => fetchPage(1))
}
onMounted(() => fetchPage(1))
</script>

<template>
  <div class="px-4 pt-4">
    <ErrorState v-if="error" :message="error" @retry="fetchPage(1)" />
    <template v-else>
      <div v-if="category">
        <RouterLink v-if="category.parent" :to="`/category/${category.parent.slug}`" class="text-sm text-muted">{{ category.parent.name }}</RouterLink>
        <h1 class="h-title">{{ category.name }}</h1>
        <p v-if="meta" class="text-sm text-muted mt-0.5">{{ meta.total }} товаров</p>
      </div>
      <div v-else class="skeleton h-8 w-1/2" />

      <div v-if="category?.children?.length" class="flex gap-2 overflow-x-auto no-scrollbar -mx-4 px-4 mt-4">
        <RouterLink v-for="c in category.children" :key="c.id" :to="`/category/${c.slug}`"
                    class="shrink-0 h-9 px-4 rounded-full border border-line bg-white text-sm grid place-items-center">{{ c.name }}</RouterLink>
      </div>

      <div class="flex gap-2 mt-3 mb-4">
        <button class="h-9 px-4 rounded-full text-sm" :class="!section ? 'bg-ink text-white' : 'bg-sand'" @click="setSection('')">Все</button>
        <button v-for="s in ui.config.sections" :key="s.id" class="h-9 px-4 rounded-full text-sm"
                :class="section === s.slug ? 'bg-ink text-white' : 'bg-sand'" @click="setSection(s.slug)">{{ s.name }}</button>
      </div>

      <GridSkeleton v-if="loading && !products.length" />
      <ProductGrid v-else :products="products" />
      <p v-if="!loading && meta && !products.length" class="text-center text-muted py-12">Здесь пока нет товаров</p>

      <div v-if="meta && meta.current_page < meta.last_page" class="py-6 text-center">
        <button class="btn-outline w-full sm:w-auto" :disabled="loading" @click="fetchPage(meta.current_page + 1)">
          {{ loading ? 'Загрузка…' : 'Показать ещё' }}
        </button>
      </div>
    </template>
  </div>
</template>
