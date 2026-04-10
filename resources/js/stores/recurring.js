import { defineStore } from 'pinia'
import api from '../utils/api'

function defaultMonth() {
  return new Date().toISOString().slice(0, 7)
}

function normalizeRecurringPayload(form) {
  const payload = { ...form }

  if (payload.next_due_date && !payload.start_date) {
    payload.start_date = payload.next_due_date
  }

  delete payload.next_due_date

  return payload
}

export const useRecurringStore = defineStore('recurring', {
  state: () => ({
    recurringTransactions: [],
    loading: false,
    calendarTimeline: [],
    calendarMonth: defaultMonth(),
    calendarLoading: false,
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
      const payload = normalizeRecurringPayload(form)
      const { data } = await api.post('/recurring-transactions', payload)
      return data.recurring_transaction
    },

    async updateRecurring(id, form) {
      const payload = normalizeRecurringPayload(form)
      const { data } = await api.put(`/recurring-transactions/${id}`, payload)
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

    async fetchCalendar(month = this.calendarMonth) {
      this.calendarLoading = true

      try {
        const { data } = await api.get('/recurring-transactions/calendar', {
          params: { month },
        })

        this.calendarMonth = data.month || month
        this.calendarTimeline = Array.isArray(data.timeline) ? data.timeline : []
      } finally {
        this.calendarLoading = false
      }
    },
  },
})
