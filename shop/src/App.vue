<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from './components/AppHeader.vue'
import AppFooter from './components/AppFooter.vue'
import BottomNav from './components/BottomNav.vue'
import ConsentBanner from './components/ConsentBanner.vue'
import AppToast from './components/AppToast.vue'

const route = useRoute()
const hideNav = computed(() => route.meta.hideNav || route.name === 'product')
</script>

<template>
  <AppHeader />
  <main class="max-w-5xl mx-auto min-h-[70vh]" :class="hideNav ? '' : 'pb-8'">
    <RouterView v-slot="{ Component }">
      <component :is="Component" :key="$route.path" />
    </RouterView>
  </main>
  <AppFooter v-if="!hideNav" />
  <BottomNav v-if="!hideNav" />
  <ConsentBanner />
  <AppToast />
</template>
