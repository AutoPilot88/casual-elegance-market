<script setup>
import { money } from '../lib/format'
import SectionBadge from './SectionBadge.vue'

defineProps({ product: { type: Object, required: true } })
</script>

<template>
  <RouterLink :to="`/product/${product.slug}`" class="block group">
    <div class="relative aspect-[3/4] rounded-2xl overflow-hidden bg-sand">
      <img v-if="product.image" :src="product.image" :alt="product.name" loading="lazy" decoding="async"
           class="w-full h-full object-cover transition duration-300 group-hover:scale-[1.03]" />
      <SectionBadge :section="product.section" small class="absolute top-2 left-2" />
    </div>
    <div class="pt-2 px-0.5">
      <div class="text-sm leading-snug line-clamp-2 min-h-[2.5em]">{{ product.name }}</div>
      <div class="mt-1 font-semibold">{{ money(product.price) }}</div>
    </div>
  </RouterLink>
</template>
