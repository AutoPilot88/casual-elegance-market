<script setup>
defineProps({ message: { type: String, default: 'Не удалось загрузить данные' } })
defineEmits(['retry'])
</script>

<template>
  <div class="py-16 text-center">
    <p class="text-muted">{{ message }}</p>
    <button class="btn-outline mt-4" @click="$emit('retry')">Повторить</button>
  </div>
</template>
