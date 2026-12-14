<script setup>
import ProductCard from './ProductCard.vue'
defineProps({ products: { type: Array, default: () => [] } })
</script>

<template>
  <!-- Horizontal swipe list on mobile, grid on desktop -->
  <div class="flex gap-3 overflow-x-auto snap-x snap-mandatory no-scrollbar -mx-4 px-4 md:grid md:grid-cols-4 lg:grid-cols-5 md:overflow-visible md:mx-0 md:px-0">
    <ProductCard v-for="p in products" :key="p.id" :product="p" class="snap-start shrink-0 w-[42%] sm:w-[30%] md:w-auto" />
  </div>
</template>
