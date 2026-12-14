<script setup>
import AppIcon from './AppIcon.vue'

const props = defineProps({ modelValue: { type: Number, required: true }, min: { type: Number, default: 1 }, max: { type: Number, default: 99 }, compact: Boolean })
const emit = defineEmits(['update:modelValue'])
const set = (v) => emit('update:modelValue', Math.max(props.min, Math.min(props.max, v)))
</script>

<template>
  <div class="inline-flex items-center rounded-xl border border-line bg-white select-none" :class="compact ? 'h-10' : 'h-12'">
    <button type="button" class="h-full grid place-items-center text-ink disabled:text-line" :class="compact ? 'w-10' : 'w-12'"
            :disabled="modelValue <= min" @click="set(modelValue - 1)" aria-label="Меньше">
      <AppIcon name="minus" :size="18" />
    </button>
    <span class="min-w-[2ch] text-center font-semibold tabular-nums">{{ modelValue }}</span>
    <button type="button" class="h-full grid place-items-center text-ink disabled:text-line" :class="compact ? 'w-10' : 'w-12'"
            :disabled="modelValue >= max" @click="set(modelValue + 1)" aria-label="Больше">
      <AppIcon name="plus" :size="18" />
    </button>
  </div>
</template>
