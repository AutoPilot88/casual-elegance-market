import { defineStore } from 'pinia'

export const useUiStore = defineStore('ui', {
  state: () => ({ toast: null, config: { name: 'Casual Elegance', currency: 'TMT', sections: [] } }),
  actions: {
    notify(text, type = 'ok') {
      const id = Date.now()
      this.toast = { id, text, type }
      setTimeout(() => { if (this.toast?.id === id) this.toast = null }, 2500)
    },
  },
})
