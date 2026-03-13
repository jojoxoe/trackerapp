import { defineStore } from 'pinia'
import api from '../utils/api'

export const useCategoryStore = defineStore('category', {
  state: () => ({
    categories: [],
    loading: false,
  }),

  getters: {
    expenseCategories: (state) => state.categories.filter(c => c.type === 'expense' || c.type === 'both'),
    incomeCategories: (state) => state.categories.filter(c => c.type === 'income' || c.type === 'both'),
  },

  actions: {
    async fetchCategories(type = '') {
      this.loading = true
      try {
        const params = type ? { type } : {}
        const { data } = await api.get('/categories', { params })
        this.categories = data.data
      } finally {
        this.loading = false
      }
    },

    async createCategory(form) {
      const { data } = await api.post('/categories', form)
      this.categories.push(data.category)
      return data.category
    },

    async updateCategory(id, form) {
      const { data } = await api.put(`/categories/${id}`, form)
      const idx = this.categories.findIndex(c => c.id === id)
      if (idx !== -1) this.categories[idx] = data.category
      return data.category
    },

    async deleteCategory(id) {
      await api.delete(`/categories/${id}`)
      this.categories = this.categories.filter(c => c.id !== id)
    },
  },
})
