<script setup>
defineProps({ count: { type: Number, default: 4 } })
</script>

<template>
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
    <div v-for="i in count" :key="i">
      <div class="skeleton aspect-[3/4] rounded-2xl" />
      <div class="skeleton h-4 mt-2 w-3/4" />
      <div class="skeleton h-4 mt-1.5 w-1/3" />
    </div>
  </div>
</template>
