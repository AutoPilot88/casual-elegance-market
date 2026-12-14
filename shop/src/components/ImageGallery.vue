<script setup>
import { onBeforeUnmount, ref } from 'vue'
import PhotoSwipe from 'photoswipe'
import 'photoswipe/style.css'
import AppIcon from './AppIcon.vue'

const props = defineProps({ images: { type: Array, default: () => [] }, alt: String })
const track = ref(null)
const imgs = ref([])
const active = ref(0)
let pswp = null

function onScroll() {
  const el = track.value
  if (el) active.value = Math.round(el.scrollLeft / el.clientWidth)
}

function goTo(i) {
  track.value?.scrollTo({ left: i * track.value.clientWidth, behavior: 'smooth' })
}

// Fullscreen viewer with pinch-zoom & swipe
function open(index) {
  const dataSource = props.images.map((src, i) => {
    const el = imgs.value[i]
    return { src, width: el?.naturalWidth || 1200, height: el?.naturalHeight || 1600, alt: props.alt }
  })
  pswp = new PhotoSwipe({
    dataSource,
    index,
    bgOpacity: 1,
    showHideAnimationType: 'fade',
    initialZoomLevel: 'fit',
    secondaryZoomLevel: 2,
    maxZoomLevel: 4,
    pinchToClose: true,
    closeOnVerticalDrag: true,
    arrowPrevTitle: 'Назад', arrowNextTitle: 'Вперёд', closeTitle: 'Закрыть', zoomTitle: 'Увеличить',
  })
  pswp.on('change', () => goTo(pswp.currIndex))
  pswp.init()
}

onBeforeUnmount(() => pswp?.destroy())
</script>

<template>
  <div class="relative">
    <div ref="track" @scroll.passive="onScroll"
         class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar aspect-[3/4] md:rounded-2xl bg-sand">
      <button v-for="(src, i) in images" :key="src" type="button" class="snap-center shrink-0 w-full h-full cursor-zoom-in"
              @click="open(i)" :aria-label="`Открыть фото ${i + 1} на весь экран`">
        <img :ref="(el) => (imgs[i] = el)" :src="src" :alt="alt" class="w-full h-full object-cover"
             :loading="i === 0 ? 'eager' : 'lazy'" :fetchpriority="i === 0 ? 'high' : 'auto'" />
      </button>
      <div v-if="!images.length" class="w-full h-full grid place-items-center text-muted">Нет фото</div>
    </div>

    <div v-if="images.length > 1" class="absolute bottom-3 inset-x-0 flex justify-center gap-1.5 pointer-events-none">
      <span v-for="(_, i) in images" :key="i" class="h-1.5 rounded-full transition-all"
            :class="i === active ? 'w-5 bg-white' : 'w-1.5 bg-white/60'" />
    </div>
    <span class="absolute bottom-3 right-3 w-9 h-9 rounded-full bg-white/85 grid place-items-center pointer-events-none">
      <AppIcon name="zoom" :size="18" />
    </span>

    <!-- thumbnails (desktop) -->
    <div v-if="images.length > 1" class="hidden md:flex gap-2 mt-3">
      <button v-for="(src, i) in images" :key="src" @click="goTo(i)"
              class="w-16 h-20 rounded-lg overflow-hidden border-2" :class="i === active ? 'border-ink' : 'border-transparent'">
        <img :src="src" class="w-full h-full object-cover" loading="lazy" />
      </button>
    </div>
  </div>
</template>
