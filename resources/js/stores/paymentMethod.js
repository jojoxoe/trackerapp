import { defineStore } from 'pinia'
import api from '../utils/api'

export const usePaymentMethodStore = defineStore('paymentMethod', {
  state: () => ({
    methods: [],
    loading: false,
  }),

  actions: {
    async fetchMethods() {
      this.loading = true
      try {
        const { data } = await api.get('/payment-methods')
        this.methods = data.data
      } finally {
        this.loading = false
      }
    },

    async createMethod(form) {
      const { data } = await api.post('/payment-methods', form)
      this.methods.push(data.payment_method)
      return data.payment_method
    },

    async updateMethod(id, form) {
      const { data } = await api.put(`/payment-methods/${id}`, form)
      const idx = this.methods.findIndex(m => m.id === id)
      if (idx !== -1) this.methods[idx] = data.payment_method
      return data.payment_method
    },

    async deleteMethod(id) {
      await api.delete(`/payment-methods/${id}`)
      this.methods = this.methods.filter(m => m.id !== id)
    },
  },
})
