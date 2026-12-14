<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../lib/api'
import { useUiStore } from '../stores/ui'
import AppIcon from '../components/AppIcon.vue'
import ErrorState from '../components/ErrorState.vue'

const ui = useUiStore()
const contacts = ref(null)
const error = ref(false)
const icons = { phone: 'phone', instagram: 'instagram', tiktok: 'tiktok', telegram: 'telegram', whatsapp: 'whatsapp', wechat: 'wechat', email: 'mail', address: 'pin' }
const colors = { phone: '#1c1917', instagram: '#d62976', tiktok: '#111', telegram: '#229ED9', whatsapp: '#25D366', wechat: '#07C160', email: '#a07c45', address: '#78716c' }

async function fetchData() {
  error.value = false
  try { contacts.value = (await api.contacts()).data } catch { error.value = true }
}

async function copy(value) {
  try {
    await navigator.clipboard.writeText(value)
    ui.notify('Скопировано')
  } catch { /* ignore */ }
}
onMounted(fetchData)
</script>

<template>
  <div class="px-4 pt-4 max-w-xl mx-auto">
    <h1 class="h-title">Контакты</h1>
    <p class="text-sm text-muted mt-1">Напишите или позвоните нам — поможем с выбором и размером.</p>

    <ErrorState v-if="error" @retry="fetchData" />
    <div v-else-if="!contacts" class="mt-4 space-y-2"><div v-for="i in 4" :key="i" class="skeleton h-16" /></div>

    <ul v-else class="mt-4 space-y-2">
      <li v-for="c in contacts" :key="c.id">
        <component :is="c.url ? 'a' : 'button'" :href="c.url" :target="c.url?.startsWith('http') ? '_blank' : undefined" rel="noopener"
                   class="w-full flex items-center gap-3 rounded-2xl bg-white border border-line p-3 text-left active:bg-sand"
                   @click="!c.url && copy(c.value)">
          <span class="w-11 h-11 rounded-xl grid place-items-center text-white shrink-0" :style="{ backgroundColor: colors[c.type] }">
            <AppIcon :name="icons[c.type] || 'phone'" />
          </span>
          <span class="flex-1 min-w-0">
            <span class="block text-xs text-muted">{{ c.label }}</span>
            <span class="block font-medium truncate">{{ c.value }}</span>
          </span>
          <AppIcon :name="c.url ? 'chevron' : 'copy'" :size="18" class="text-muted" />
        </component>
      </li>
    </ul>
  </div>
</template>
