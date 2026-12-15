<script setup>
import { consent, setConsent, track } from '../lib/analytics'

async function accept() {
  await setConsent('granted')
  track('page_view')
}
</script>

<template>
  <Transition enter-from-class="translate-y-full opacity-0" enter-active-class="transition duration-300"
              leave-to-class="translate-y-full opacity-0" leave-active-class="transition duration-200">
    <div v-if="consent === null" class="fixed inset-x-0 bottom-0 z-50 p-3 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] md:bottom-4 md:left-auto md:right-4 md:max-w-sm">
      <div class="rounded-2xl bg-ink text-white p-4 shadow-2xl">
        <p class="text-sm leading-relaxed text-white/90">
          Мы сохраняем корзину на вашем устройстве и собираем обезличенную статистику посещений, чтобы сделать магазин удобнее.
          <RouterLink to="/agreement" class="underline text-white">Пользовательское соглашение</RouterLink>
          и <RouterLink to="/privacy" class="underline text-white">Политика конфиденциальности</RouterLink>
        </p>
        <div class="mt-3 grid grid-cols-2 gap-2">
          <button class="btn h-11 bg-white/10 text-white" @click="setConsent('denied')">Отклонить</button>
          <button class="btn h-11 bg-white text-ink" @click="accept">Принять</button>
        </div>
      </div>
    </div>
  </Transition>
</template>
