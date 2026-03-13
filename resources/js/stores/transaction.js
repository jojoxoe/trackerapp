import { defineStore } from 'pinia'
import api from '../utils/api'

export const useTransactionStore = defineStore('transaction', {
  state: () => ({
    transactions: [],
    pagination: null,
    loading: false,
    filters: {
      type: '',
      category_id: '',
      payment_method_id: '',
      date_from: '',
      date_to: '',
      search: '',
    },
  }),

  actions: {
    async fetchTransactions(page = 1) {
      this.loading = true
      try {
        const params = { page, ...this.filters }
        Object.keys(params).forEach(k => !params[k] && delete params[k])
        const { data } = await api.get('/transactions', { params })
        this.transactions = data.data
        this.pagination = data.meta
      } finally {
        this.loading = false
      }
    },

    async createTransaction(form) {
      const { data } = await api.post('/transactions', form)
      return data.transaction
    },

    async updateTransaction(id, form) {
      const { data } = await api.put(`/transactions/${id}`, form)
      return data.transaction
    },

    async deleteTransaction(id) {
      await api.delete(`/transactions/${id}`)
    },
  },
})
