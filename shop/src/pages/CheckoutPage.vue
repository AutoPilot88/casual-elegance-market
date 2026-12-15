<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../lib/api'
import { money, plural } from '../lib/format'
import { getVisitorId, track } from '../lib/analytics'
import { useCartStore } from '../stores/cart'
import { useCustomerStore } from '../stores/customer'
import { useUiStore } from '../stores/ui'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const customer = useCustomerStore()
const ui = useUiStore()

const isBuyNow = computed(() => route.query.mode === 'now')
const items = computed(() => (isBuyNow.value ? (cart.buyNow ? [cart.buyNow] : []) : cart.items))
const count = computed(() => items.value.reduce((n, i) => n + i.qty, 0))
const total = computed(() => items.value.reduce((n, i) => n + i.qty * i.price, 0))

const errors = reactive({ name: '', phone: '' })
const sending = ref(false)

// Turkmenistan code is prefilled; the field stays editable for foreign numbers
const PHONE_CODE = '993'
const PHONE_PREFIX = `+${PHONE_CODE} `
const TM_LOCAL_DIGITS = 8

onMounted(async () => {
  if (!customer.phone.replace(/\D/g, '')) customer.phone = PHONE_PREFIX
  if (!items.value.length) return router.replace('/cart')
  track('checkout_start')
  try {
    const removed = await cart.refresh(isBuyNow.value ? 'buyNow' : 'items')
    if (removed.length) ui.notify(`Больше недоступно: ${removed.join(', ')}`, 'error')
  } catch { /* keep snapshot */ }
})

const phoneDigits = computed(() => customer.phone.replace(/\D/g, ''))

const isTm = computed(() => phoneDigits.value.startsWith(PHONE_CODE))

function validate() {
  errors.name = customer.name.trim().length < 2 ? 'Укажите имя' : ''
  const d = phoneDigits.value
  if (isTm.value && d.length === PHONE_CODE.length) errors.phone = 'Укажите номер телефона'
  else if (isTm.value && d.length !== PHONE_CODE.length + TM_LOCAL_DIGITS) errors.phone = `После +${PHONE_CODE} должно быть ${TM_LOCAL_DIGITS} цифр`
  else errors.phone = d.length < 6 || d.length > 15 ? 'Укажите номер телефона' : ''
  return !errors.name && !errors.phone
}

// "+99365123456" → "+993 65 123456"
function formatPhone(raw) {
  const clean = raw.replace(/[^\d+\s\-()]/g, '')
  const digits = clean.replace(/\D/g, '')
  if (!digits.startsWith(PHONE_CODE)) return clean.slice(0, 20)
  // drop the domestic trunk "8" if typed after the code: +993 8 65… → +993 65…
  const local = digits.slice(PHONE_CODE.length).replace(/^8/, '').slice(0, TM_LOCAL_DIGITS)
  return PHONE_PREFIX + (local.length > 2 ? `${local.slice(0, 2)} ${local.slice(2)}` : local)
}

function onPhoneInput(e) {
  const formatted = formatPhone(e.target.value)
  customer.phone = formatted
  e.target.value = formatted // keep the field in sync even when the model value didn't change
  if (errors.phone) validate()
}

function onPhoneFocus(e) {
  if (!phoneDigits.value) customer.phone = PHONE_PREFIX
  const el = e.target
  requestAnimationFrame(() => el.setSelectionRange(el.value.length, el.value.length)) // caret after the code
}

function onPhoneBlur() {
  if (!phoneDigits.value) customer.phone = PHONE_PREFIX
  if (errors.phone) validate()
}

async function submit() {
  if (!validate()) return
  sending.value = true
  try {
    const { data } = await api.createOrder({
      name: customer.name.trim(),
      phone: customer.phone.trim(),
      items: items.value.map((i) => ({ product_id: i.id, quantity: i.qty })),
      visitor_id: getVisitorId(),
    })
    track('order_placed')
    customer.lastOrder = { number: data.number, total: data.total, at: Date.now() }
    if (isBuyNow.value) cart.buyNow = null
    else cart.clear()
    router.replace({ name: 'order-success', params: { number: data.number } })
  } catch (e) {
    if (e.errors?.name) errors.name = e.errors.name[0]
    if (e.errors?.phone) errors.phone = e.errors.phone[0]
    ui.notify(e.errors?.items?.[0] || e.message, 'error')
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <form class="px-4 pt-4 pb-40 md:pb-10 max-w-xl mx-auto" @submit.prevent="submit" novalidate>
    <h1 class="h-title">Оформление заказа</h1>

    <section class="mt-4 rounded-2xl bg-white border border-line divide-y divide-line">
      <div v-for="item in items" :key="item.id" class="flex gap-3 p-3">
        <div class="shrink-0 w-14 h-[74px] rounded-lg overflow-hidden bg-sand">
          <img v-if="item.image" :src="item.image" :alt="item.name" class="w-full h-full object-cover" />
        </div>
        <div class="flex-1 min-w-0">
          <div class="text-sm leading-snug line-clamp-2">{{ item.name }}</div>
          <div class="text-xs text-muted mt-1">{{ item.qty }} × {{ money(item.price) }}</div>
        </div>
        <div class="font-semibold text-sm whitespace-nowrap">{{ money(item.qty * item.price) }}</div>
      </div>
      <div class="flex justify-between p-3 text-sm">
        <span class="text-muted">{{ count }} {{ plural(count, 'товар', 'товара', 'товаров') }}</span>
        <span class="font-semibold text-base">Итого: {{ money(total) }}</span>
      </div>
    </section>

    <section class="mt-6 space-y-4">
      <h2 class="font-semibold">Ваши данные</h2>
      <label class="block">
        <span class="text-sm text-muted">Имя *</span>
        <input v-model="customer.name" class="input mt-1" :class="errors.name && 'border-red-500'" type="text"
               autocomplete="name" autocapitalize="words" enterkeyhint="next" placeholder="Как к вам обращаться"
               @blur="errors.name && validate()" />
        <span v-if="errors.name" class="text-xs text-red-600 mt-1 block">{{ errors.name }}</span>
      </label>
      <label class="block">
        <span class="text-sm text-muted">Номер телефона *</span>
        <input :value="customer.phone" class="input mt-1" :class="errors.phone && 'border-red-500'" type="tel"
               inputmode="tel" autocomplete="tel" enterkeyhint="done" placeholder="+993 65 123456"
               @input="onPhoneInput" @focus="onPhoneFocus" @blur="onPhoneBlur" />
        <span v-if="errors.phone" class="text-xs text-red-600 mt-1 block">{{ errors.phone }}</span>
      </label>
      <p class="text-xs text-muted leading-relaxed">
        Менеджер свяжется с вами для подтверждения заказа. Имя и телефон сохранятся на этом устройстве для следующих заказов.
        Нажимая «Оформить», вы принимаете <RouterLink to="/agreement" class="underline">пользовательское соглашение</RouterLink>
        и <RouterLink to="/privacy" class="underline">политику конфиденциальности</RouterLink>.
      </p>
    </section>

    <div class="fixed inset-x-0 bottom-0 z-30 bg-white/95 backdrop-blur border-t border-line px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] md:static md:bg-transparent md:border-0 md:px-0 md:mt-6">
      <button type="submit" class="btn-primary w-full max-w-xl mx-auto flex" :disabled="sending || !items.length">
        {{ sending ? 'Отправляем…' : `Оформить · ${money(total)}` }}
      </button>
    </div>
  </form>
</template>
