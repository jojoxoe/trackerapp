import { defineStore } from 'pinia'
import api from '../utils/api'

export const useSettingsStore = defineStore('settings', {
  state: () => ({
    settings: null,
    loading: false,
  }),

  actions: {
    async fetchSettings() {
      this.loading = true
      try {
        const { data } = await api.get('/user/settings')
        this.settings = data.settings
      } finally {
        this.loading = false
      }
    },

    async updateSettings(form) {
      const { data } = await api.put('/user/settings', form)
      this.settings = data.settings
      return data.settings
    },
  },
})
