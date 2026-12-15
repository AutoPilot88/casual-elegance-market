<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../lib/api'
import CategoryTree from '../components/CategoryTree.vue'
import ProductRail from '../components/ProductRail.vue'
import GridSkeleton from '../components/GridSkeleton.vue'
import ErrorState from '../components/ErrorState.vue'
import AppIcon from '../components/AppIcon.vue'

const data = ref(null)
const error = ref(false)

async function fetchData() {
  error.value = false
  try { data.value = await api.home() } catch { error.value = true }
}
onMounted(fetchData)
</script>

<template>
  <div class="px-4 pt-5 space-y-8">
    <section class="rounded-3xl bg-ink text-white px-6 py-8 relative overflow-hidden">
      <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-blush/70 blur-2xl" />
      <p class="text-xs uppercase tracking-[.25em] text-white/60">Новая коллекция</p>
      <h1 class="font-serif text-3xl leading-tight mt-2">Элегантность<br />на каждый день</h1>
      <RouterLink to="/catalog" class="btn h-11 bg-white text-ink mt-5 text-sm">Смотреть каталог <AppIcon name="chevron" :size="18" /></RouterLink>
    </section>

    <ErrorState v-if="error" @retry="fetchData" />

    <template v-else-if="!data">
      <div class="skeleton h-40" />
      <GridSkeleton :count="2" />
    </template>

    <template v-else>
      <section v-for="s in data.sections" :key="s.id">
        <div class="flex items-end justify-between mb-3">
          <h2 class="h-title">{{ s.name }}</h2>
          <RouterLink :to="{ name: 'catalog' }" class="text-sm text-brand-dark py-1">Все</RouterLink>
        </div>
        <ProductRail :products="s.products" />
      </section>

      <section v-if="data.categories.length">
        <h2 class="h-title mb-3">Категории</h2>
        <CategoryTree :nodes="data.categories" />
      </section>
    </template>
  </div>
</template>
