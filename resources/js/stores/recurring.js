import { defineStore } from 'pinia'
import api from '../utils/api'

export const useRecurringStore = defineStore('recurring', {
  state: () => ({
    recurringTransactions: [],
    loading: false,
  }),

  actions: {
    async fetchRecurring() {
      this.loading = true
      try {
        const { data } = await api.get('/recurring-transactions')
        this.recurringTransactions = data.data
      } finally {
        this.loading = false
      }
    },

    async createRecurring(form) {
      const { data } = await api.post('/recurring-transactions', form)
      return data.recurring_transaction
    },

    async updateRecurring(id, form) {
      const { data } = await api.put(`/recurring-transactions/${id}`, form)
      return data.recurring_transaction
    },

    async deleteRecurring(id) {
      await api.delete(`/recurring-transactions/${id}`)
      this.recurringTransactions = this.recurringTransactions.filter(r => r.id !== id)
    },

    async toggleRecurring(id) {
      const { data } = await api.post(`/recurring-transactions/${id}/toggle`)
      const idx = this.recurringTransactions.findIndex(r => r.id === id)
      if (idx !== -1) this.recurringTransactions[idx] = data.recurring_transaction
    },
  },
})
