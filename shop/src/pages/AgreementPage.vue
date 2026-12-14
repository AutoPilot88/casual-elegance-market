<script setup>
import { consent, setConsent, track } from '../lib/analytics'
import { useUiStore } from '../stores/ui'

const ui = useUiStore()
async function accept() {
  await setConsent('granted')
  track('page_view')
  ui.notify('Спасибо!')
}
</script>

<template>
  <article class="px-4 pt-4 max-w-2xl mx-auto text-[15px] leading-relaxed space-y-4">
    <h1 class="h-title">Пользовательское соглашение</h1>
    <p class="text-sm text-muted">Шаблон — замените текст на юридически согласованный перед запуском.</p>

    <h2 class="font-semibold text-lg">1. Какие данные мы обрабатываем</h2>
    <p>При оформлении заказа вы указываете имя и номер телефона. Эти данные передаются магазину только для обработки заказа и связи с вами.</p>

    <h2 class="font-semibold text-lg">2. Данные на вашем устройстве</h2>
    <p>Корзина, имя и номер телефона хранятся в памяти вашего браузера, чтобы не вводить их повторно. Вы можете удалить их, очистив данные сайта в настройках браузера.</p>

    <h2 class="font-semibold text-lg">3. Статистика посещений</h2>
    <p>С вашего согласия мы собираем обезличенную статистику: какие страницы и товары просматриваются, добавления в корзину, тип устройства и источник перехода. Мы не используем сторонние сервисы аналитики и не передаём эти данные третьим лицам.</p>

    <h2 class="font-semibold text-lg">4. Согласие</h2>
    <p>Вы можете в любой момент изменить своё решение.</p>
    <p class="text-sm">Текущий статус: <b>{{ consent === 'granted' ? 'согласие дано' : consent === 'denied' ? 'отказ' : 'не выбрано' }}</b></p>
    <div class="grid grid-cols-2 gap-2 pt-2">
      <button class="btn-outline" @click="setConsent('denied')">Отказаться</button>
      <button class="btn-primary" @click="accept">Согласиться</button>
    </div>
  </article>
</template>
