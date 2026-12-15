<script setup>
import { useCartStore } from '../stores/cart'
import AppIcon from './AppIcon.vue'

const cart = useCartStore()
const items = [
  { to: '/', label: 'Главная', icon: 'home', exact: true },
  { to: '/catalog', label: 'Категории', icon: 'grid' },
  { to: '/cart', label: 'Корзина', icon: 'bag', badge: true },
  { to: '/contacts', label: 'Контакты', icon: 'phone' },
]
</script>

<template>
  <nav class="fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-line pb-safe md:hidden">
    <div class="grid grid-cols-4">
      <RouterLink v-for="i in items" :key="i.to" :to="i.to" v-slot="{ isActive, isExactActive, href, navigate }" custom>
        <a :href="href" @click="navigate"
           class="relative flex flex-col items-center justify-center gap-0.5 h-16 text-[11px]"
           :class="(i.exact ? isExactActive : isActive) ? 'text-ink' : 'text-muted'">
          <span class="relative">
            <AppIcon :name="i.icon" :size="24" />
            <span v-if="i.badge && cart.count"
                  class="absolute -top-1.5 -right-2.5 min-w-[18px] h-[18px] px-1 rounded-full bg-brand text-white text-[10px] font-semibold grid place-items-center">
              {{ cart.count > 99 ? '99+' : cart.count }}
            </span>
          </span>
          {{ i.label }}
        </a>
      </RouterLink>
    </div>
  </nav>
</template>
