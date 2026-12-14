<script setup>
import { useRoute } from 'vue-router'
import { money } from '../lib/format'
import { useCustomerStore } from '../stores/customer'
import AppIcon from '../components/AppIcon.vue'

const route = useRoute()
const customer = useCustomerStore()
const order = customer.lastOrder?.number === route.params.number ? customer.lastOrder : null
</script>

<template>
  <div class="px-6 py-16 text-center max-w-md mx-auto">
    <div class="mx-auto w-20 h-20 rounded-full bg-stock/10 text-stock grid place-items-center"><AppIcon name="check" :size="40" /></div>
    <h1 class="h-title mt-6">Спасибо за заказ!</h1>
    <p class="mt-2 text-muted">Заказ <b class="text-ink">№{{ route.params.number }}</b> принят<span v-if="order"> на сумму <b class="text-ink">{{ money(order.total) }}</b></span>.</p>
    <p class="mt-1 text-muted">Менеджер скоро свяжется с вами по телефону {{ customer.phone }}.</p>
    <div class="mt-8 grid gap-2">
      <RouterLink to="/catalog" class="btn-primary">Продолжить покупки</RouterLink>
      <RouterLink to="/contacts" class="btn-ghost">Связаться с нами</RouterLink>
    </div>
  </div>
</template>
