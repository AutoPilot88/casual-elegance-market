<script setup>
import { ref } from 'vue'
import AppIcon from './AppIcon.vue'

defineOptions({ name: 'CategoryTree' })
defineProps({ nodes: { type: Array, default: () => [] }, depth: { type: Number, default: 0 } })
const open = ref({})
</script>

<template>
  <ul :class="depth ? 'pl-4 border-l border-line ml-5' : 'divide-y divide-line rounded-2xl bg-white border border-line overflow-hidden'">
    <li v-for="n in nodes" :key="n.id">
      <div class="flex items-center">
        <RouterLink :to="`/category/${n.slug}`" class="flex-1 flex items-center gap-3 min-h-[52px] px-4 py-2 active:bg-sand">
          <img v-if="n.image && !depth" :src="n.image" class="w-9 h-9 rounded-lg object-cover" loading="lazy" />
          <span :class="depth ? 'text-[15px]' : 'font-medium'">{{ n.name }}</span>
        </RouterLink>
        <button v-if="n.children?.length" class="w-12 h-12 grid place-items-center text-muted"
                @click="open[n.id] = !open[n.id]" :aria-label="open[n.id] ? 'Свернуть' : 'Развернуть'">
          <AppIcon name="down" :size="20" class="transition" :class="open[n.id] ? 'rotate-180' : ''" />
        </button>
        <AppIcon v-else name="chevron" :size="18" class="mr-4 text-line" />
      </div>
      <CategoryTree v-if="n.children?.length && open[n.id]" :nodes="n.children" :depth="depth + 1" class="pb-2" />
    </li>
  </ul>
</template>
