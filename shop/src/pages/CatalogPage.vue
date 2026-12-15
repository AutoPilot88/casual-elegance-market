<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../lib/api'
import ProductRail from '../components/ProductRail.vue'
import GridSkeleton from '../components/GridSkeleton.vue'
import ErrorState from '../components/ErrorState.vue'
import AppIcon from '../components/AppIcon.vue'

const groups = ref(null)
const error = ref(false)

async function fetchData() {
  error.value = false
  try { groups.value = (await api.catalog()).data } catch { error.value = true }
}

function jump(slug) {
  document.getElementById(`cat-${slug}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
onMounted(fetchData)
</script>

<template>
  <div class="pt-4">
    <h1 class="h-title px-4">Категории</h1>

    <ErrorState v-if="error" @retry="fetchData" />
    <div v-else-if="!groups" class="px-4 mt-4"><GridSkeleton /></div>

    <template v-else>
      <!-- quick jump chips -->
      <div class="sticky top-14 z-20 bg-cream/95 backdrop-blur py-3 mt-1">
        <div class="flex gap-2 overflow-x-auto no-scrollbar px-4">
          <button v-for="g in groups" :key="g.id" @click="jump(g.slug)"
                  class="shrink-0 h-9 px-4 rounded-full border border-line bg-white text-sm active:bg-sand">{{ g.name }}</button>
        </div>
      </div>

      <section v-for="g in groups" :key="g.id" :id="`cat-${g.slug}`" class="px-4 pt-4 pb-4 scroll-mt-28">
        <RouterLink :to="`/category/${g.slug}`" class="flex items-center justify-between mb-3">
          <h2 class="h-title">{{ g.name }}</h2>
          <span class="text-sm text-brand-dark flex items-center">Все <AppIcon name="chevron" :size="16" /></span>
        </RouterLink>
        <ProductRail :products="g.products" />
      </section>
      <p v-if="!groups.length" class="text-center text-muted py-16">Каталог пока пуст</p>
    </template>
  </div>
</template>
