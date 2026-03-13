import { defineStore } from 'pinia'
import api from '../utils/api'

export const useNotificationStore = defineStore('notification', {
  state: () => ({
    notifications: [],
    unreadCount: 0,
    loading: false,
  }),

  actions: {
    async fetchNotifications() {
      this.loading = true
      try {
        const { data } = await api.get('/notifications')
        this.notifications = data.data
        this.unreadCount = data.data.filter(n => !n.read_at).length
      } finally {
        this.loading = false
      }
    },

    async markAsRead(id) {
      await api.put(`/notifications/${id}/read`)
      const n = this.notifications.find(n => n.id === id)
      if (n) {
        n.read_at = new Date().toISOString()
        this.unreadCount = Math.max(0, this.unreadCount - 1)
      }
    },

    async markAllAsRead() {
      await api.put('/notifications/read-all')
      this.notifications.forEach(n => n.read_at = n.read_at || new Date().toISOString())
      this.unreadCount = 0
    },

    async deleteNotification(id) {
      await api.delete(`/notifications/${id}`)
      const n = this.notifications.find(n => n.id === id)
      if (n && !n.read_at) this.unreadCount = Math.max(0, this.unreadCount - 1)
      this.notifications = this.notifications.filter(n => n.id !== id)
    },
  },
})
