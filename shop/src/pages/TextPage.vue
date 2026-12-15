<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../lib/api'
import { consent, setConsent, track } from '../lib/analytics'
import { useUiStore } from '../stores/ui'
import ErrorState from '../components/ErrorState.vue'

// slug of the text page in the API: "agreement" | "privacy"
const props = defineProps({ slug: { type: String, required: true } })

const ui = useUiStore()
const page = ref(null)
const error = ref(false)

async function load() {
  error.value = false
  try { page.value = (await api.page(props.slug)).data } catch { error.value = true }
}
onMounted(load)

const updated = (d) => new Date(d).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' })

async function accept() {
  await setConsent('granted')
  track('page_view')
  ui.notify('Спасибо! Согласие сохранено')
}
async function decline() {
  await setConsent('denied')
  ui.notify('Статистика не собирается')
}
</script>

<template>
  <article class="px-4 pt-4 pb-8 max-w-2xl mx-auto">
    <ErrorState v-if="error" @retry="load" />
    <template v-else-if="!page">
      <div class="skeleton h-8 w-3/4 mb-4" />
      <div v-for="i in 6" :key="i" class="skeleton h-4 mb-2" />
    </template>
    <template v-else>
      <h1 class="h-title">{{ page.title }}</h1>
      <!-- body is HTML written by the shop admin (trusted) -->
      <div class="legal mt-4" v-html="page.body" />
      <p v-if="page.updated_at" class="text-xs text-muted mt-6">Редакция от {{ updated(page.updated_at) }}</p>
    </template>

    <section class="mt-6 rounded-2xl bg-white border border-line p-4">
      <h2 class="font-semibold">Статистика посещений</h2>
      <p class="text-sm text-muted mt-1">
        Сейчас: <b class="text-ink">{{ consent === 'granted' ? 'согласие дано' : consent === 'denied' ? 'отказ' : 'не выбрано' }}</b>
      </p>
      <div class="grid grid-cols-2 gap-2 mt-3">
        <button class="btn-outline" @click="decline">Отказаться</button>
        <button class="btn-primary" @click="accept">Согласиться</button>
      </div>
    </section>
  </article>
</template>

<style scoped>
.legal { font-size: 15px; line-height: 1.65; }
.legal :deep(h2) { font-size: 1.125rem; font-weight: 600; margin: 1.5rem 0 .5rem; }
.legal :deep(h3) { font-weight: 600; margin: 1.25rem 0 .4rem; }
.legal :deep(p) { margin: .6rem 0; }
.legal :deep(ul), .legal :deep(ol) { margin: .6rem 0; padding-left: 1.25rem; }
.legal :deep(ul) { list-style: disc; }
.legal :deep(ol) { list-style: decimal; }
.legal :deep(li) { margin: .3rem 0; }
.legal :deep(li::marker) { color: var(--color-brand); }
.legal :deep(a) { color: var(--color-brand-dark); text-decoration: underline; }
.legal :deep(strong) { font-weight: 600; }
</style>
