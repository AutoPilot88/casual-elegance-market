<script setup>
import { onMounted, ref } from 'vue'
import { money, plural } from '../lib/format'
import { useCartStore } from '../stores/cart'
import { useUiStore } from '../stores/ui'
import QtyStepper from '../components/QtyStepper.vue'
import AppIcon from '../components/AppIcon.vue'

const cart = useCartStore()
const ui = useUiStore()
const confirmClear = ref(false)

onMounted(async () => {
  try {
    const removed = await cart.refresh()
    if (removed.length) ui.notify(`Больше недоступно: ${removed.join(', ')}`, 'error')
  } catch { /* offline: keep stored snapshot */ }
})

function clear() {
  cart.clear()
  confirmClear.value = false
}
</script>

<template>
  <div class="px-4 pt-4">
    <div class="flex items-center justify-between">
      <h1 class="h-title">Корзина</h1>
      <button v-if="cart.items.length" class="text-sm text-muted flex items-center gap-1 h-10 px-2" @click="confirmClear = true">
        <AppIcon name="trash" :size="18" /> Очистить
      </button>
    </div>

    <div v-if="!cart.items.length" class="py-20 text-center">
      <div class="mx-auto w-16 h-16 rounded-full bg-sand grid place-items-center text-muted"><AppIcon name="bag" :size="28" /></div>
      <p class="mt-4 font-medium">Корзина пуста</p>
      <p class="text-sm text-muted mt-1">Добавьте товары из каталога</p>
      <RouterLink to="/catalog" class="btn-primary mt-6">Перейти в каталог</RouterLink>
    </div>

    <template v-else>
      <TransitionGroup tag="ul" class="mt-3 space-y-3" leave-active-class="transition duration-200" leave-to-class="opacity-0 -translate-x-6">
        <li v-for="item in cart.items" :key="item.id" class="flex gap-3 rounded-2xl bg-white border border-line p-3">
          <RouterLink :to="`/product/${item.slug}`" class="shrink-0 w-20 h-[106px] rounded-xl overflow-hidden bg-sand">
            <img v-if="item.image" :src="item.image" :alt="item.name" class="w-full h-full object-cover" loading="lazy" />
          </RouterLink>
          <div class="flex-1 min-w-0 flex flex-col">
            <div class="flex gap-2">
              <RouterLink :to="`/product/${item.slug}`" class="flex-1 text-sm leading-snug line-clamp-2">{{ item.name }}</RouterLink>
              <button class="-mt-1 -mr-1 w-9 h-9 grid place-items-center text-muted shrink-0" @click="cart.remove(item.id)" aria-label="Удалить">
                <AppIcon name="close" :size="18" />
              </button>
            </div>
            <div class="text-xs text-muted mt-0.5">{{ money(item.price) }} / шт.<span v-if="item.section"> · {{ item.section.name }}</span></div>
            <div class="mt-auto flex items-end justify-between pt-2">
              <QtyStepper :model-value="item.qty" @update:model-value="(v) => cart.setQty(item.id, v)" compact />
              <span class="font-semibold">{{ money(item.price * item.qty) }}</span>
            </div>
          </div>
        </li>
      </TransitionGroup>

      <div class="h-36" />
      <div class="fixed inset-x-0 bottom-16 md:bottom-0 z-20 bg-white/95 backdrop-blur border-t border-line px-4 py-3 md:static md:bg-transparent md:border-0 md:px-0">
        <div class="max-w-5xl mx-auto flex items-center gap-4">
          <div class="leading-tight">
            <div class="text-xs text-muted">{{ cart.count }} {{ plural(cart.count, 'товар', 'товара', 'товаров') }}</div>
            <div class="text-xl font-semibold">{{ money(cart.total) }}</div>
          </div>
          <RouterLink to="/checkout" class="btn-primary flex-1 md:flex-none md:ml-auto">Оформить заказ</RouterLink>
        </div>
      </div>
    </template>

    <!-- clear confirmation sheet -->
    <Transition enter-from-class="opacity-0" enter-active-class="transition" leave-to-class="opacity-0" leave-active-class="transition">
      <div v-if="confirmClear" class="fixed inset-0 z-50 bg-black/40 flex items-end md:items-center justify-center" @click.self="confirmClear = false">
        <div class="w-full md:max-w-sm bg-white rounded-t-3xl md:rounded-3xl p-5 pb-[calc(env(safe-area-inset-bottom)+1.25rem)]">
          <p class="font-semibold text-lg">Очистить корзину?</p>
          <p class="text-sm text-muted mt-1">Все товары будут удалены из корзины.</p>
          <div class="grid grid-cols-2 gap-2 mt-5">
            <button class="btn-outline" @click="confirmClear = false">Отмена</button>
            <button class="btn bg-red-600 text-white" @click="clear">Очистить</button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>
