<script setup>
import { useUiStore } from '../stores/ui'
import AppIcon from './AppIcon.vue'
const ui = useUiStore()
</script>

<template>
  <Transition enter-from-class="-translate-y-4 opacity-0" enter-active-class="transition duration-200"
              leave-to-class="-translate-y-4 opacity-0" leave-active-class="transition duration-200">
    <div v-if="ui.toast" :key="ui.toast.id" class="fixed top-3 inset-x-3 z-[60] flex justify-center pointer-events-none">
      <div class="flex items-center gap-2 rounded-xl px-4 py-3 shadow-lg text-sm text-white"
           :class="ui.toast.type === 'error' ? 'bg-red-600' : 'bg-ink'">
        <AppIcon :name="ui.toast.type === 'error' ? 'close' : 'check'" :size="18" />
        {{ ui.toast.text }}
      </div>
    </div>
  </Transition>
</template>
