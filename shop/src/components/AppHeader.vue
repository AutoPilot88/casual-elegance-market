<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useCartStore } from '../stores/cart'
import { useUiStore } from '../stores/ui'
import AppIcon from './AppIcon.vue'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const ui = useUiStore()
const isHome = computed(() => route.name === 'home')

function back() {
  if (window.history.state?.back) router.back()
  else router.push('/')
}
</script>

<template>
  <header class="sticky top-0 z-30 bg-cream/90 backdrop-blur border-b border-line/70">
    <div class="max-w-5xl mx-auto h-14 px-2 flex items-center gap-1">
      <button v-if="!isHome" class="w-11 h-11 grid place-items-center rounded-full active:bg-sand" @click="back" aria-label="Назад">
        <AppIcon name="back" />
      </button>
      <RouterLink to="/" class="font-serif text-xl font-semibold tracking-wide px-2 truncate" :class="isHome ? '' : 'md:block'">
        {{ ui.config.name }}
      </RouterLink>
      <div class="flex-1" />
      <nav class="hidden md:flex items-center gap-1 text-sm">
        <RouterLink to="/catalog" class="px-3 py-2 rounded-lg hover:bg-sand">Категории</RouterLink>
        <RouterLink to="/contacts" class="px-3 py-2 rounded-lg hover:bg-sand">Контакты</RouterLink>
      </nav>
      <RouterLink to="/cart" class="relative w-11 h-11 grid place-items-center rounded-full active:bg-sand" aria-label="Корзина">
        <AppIcon name="bag" />
        <span v-if="cart.count" class="absolute top-1 right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-white text-[10px] font-semibold grid place-items-center">
          {{ cart.count > 99 ? '99+' : cart.count }}
        </span>
      </RouterLink>
    </div>
  </header>
</template>
