<script setup>
defineProps({ section: Object, small: Boolean })
</script>

<template>
  <span v-if="section"
        class="inline-flex items-center gap-1 rounded-full font-medium text-white whitespace-nowrap"
        :class="small ? 'text-[10px] px-2 py-0.5' : 'text-xs px-2.5 py-1'"
        :style="{ backgroundColor: section.color || (section.slug === 'preorder' ? '#b7791f' : '#2f7d4f') }">
    {{ section.name }}
  </span>
</template>
