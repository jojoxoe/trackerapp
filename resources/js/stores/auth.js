import { defineStore } from 'pinia'
import api, { initCsrf } from '../utils/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.user,
  },

  actions: {
    async fetchUser() {
      try {
        const { data } = await api.get('/user')
        this.user = data.user
      } catch {
        this.user = null
      }
    },

    async login(credentials) {
      await initCsrf()
      const { data } = await api.post('/login', credentials)
      this.user = data.user
    },

    async register(form) {
      await initCsrf()
      const { data } = await api.post('/register', form)
      this.user = data.user
    },

    async logout() {
      await api.post('/logout')
      this.user = null
    },

    async updateProfile(form) {
      const { data } = await api.put('/user/profile', form)
      this.user = data.user
    },
  },
})
