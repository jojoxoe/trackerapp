import { defineStore } from 'pinia'
import api from '../utils/api'

export const useBudgetStore = defineStore('budget', {
  state: () => ({
    budgets: [],
    loading: false,
  }),

  actions: {
    async fetchBudgets() {
      this.loading = true
      try {
        const { data } = await api.get('/budgets')
        this.budgets = data.data
      } finally {
        this.loading = false
      }
    },

    async createBudget(form) {
      const { data } = await api.post('/budgets', form)
      return data.budget
    },

    async updateBudget(id, form) {
      const { data } = await api.put(`/budgets/${id}`, form)
      return data.budget
    },

    async deleteBudget(id) {
      await api.delete(`/budgets/${id}`)
      this.budgets = this.budgets.filter(b => b.id !== id)
    },
  },
})
