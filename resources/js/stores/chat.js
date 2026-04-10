import { defineStore } from 'pinia'
import api from '../utils/api'

let localMessageId = 0

function nextLocalId(prefix) {
  localMessageId += 1
  return `${prefix}-${localMessageId}`
}

function noticeForReason(reason) {
  if (reason === 'quota_exceeded') {
    return 'AI quota is temporarily exhausted. Using local coaching from your records for now.'
  }

  if (reason === 'missing_api_key') {
    return 'AI key is not configured yet. Using local coaching from your records.'
  }

  if (reason === 'auth_failed') {
    return 'AI credentials were rejected. Using local coaching from your records.'
  }

  if (reason === 'model_not_found') {
    return 'Configured AI model is unavailable. Using local coaching from your records.'
  }

  return 'AI is temporarily unavailable. Using local coaching from your records.'
}

export const useChatStore = defineStore('chat', {
  state: () => ({
    messages: [],
    summary: null,
    loadingSummary: false,
    loadingHistory: false,
    sending: false,
    error: '',
    statusNotice: '',
    panelOpen: false,
    months: 3,
  }),

  getters: {
    hasMessages: (state) => state.messages.length > 0,
  },

  actions: {
    async fetchSummary(months = this.months) {
      this.loadingSummary = true
      this.error = ''

      try {
        const { data } = await api.get('/chatbot/context-summary', { params: { months } })
        this.summary = data.summary
        this.months = months
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to load assistant summary.'
      } finally {
        this.loadingSummary = false
      }
    },

    async fetchHistory() {
      if (this.loadingHistory) {
        return
      }

      this.loadingHistory = true

      try {
        const { data } = await api.get('/chatbot/history')
        const historyMessages = Array.isArray(data.messages) ? data.messages : []

        this.messages = historyMessages.map((message) => ({
          id: message.id || nextLocalId(message.role === 'assistant' ? 'assistant' : 'user'),
          role: message.role === 'assistant' ? 'assistant' : 'user',
          content: message.content || '',
          summary: message.summary || '',
          tips: message.tips || [],
          alerts: message.alerts || [],
          source: message.source || 'unknown',
          reason: null,
          model: message.model || null,
          created_at: message.created_at || new Date().toISOString(),
        }))
      } catch {
        this.messages = []
      } finally {
        this.loadingHistory = false
      }
    },

    async sendMessage(content) {
      const message = String(content || '').trim()

      if (!message || this.sending) {
        return
      }

      this.error = ''
      this.messages.push({
        id: nextLocalId('user'),
        role: 'user',
        content: message,
        created_at: new Date().toISOString(),
      })

      this.sending = true

      try {
        const { data } = await api.post('/chatbot/chat', {
          message,
          include_context: true,
          months: this.months,
        })

        this.statusNotice = data.source === 'fallback'
          ? noticeForReason(data.reason)
          : ''

        this.messages.push({
          id: nextLocalId('assistant'),
          role: 'assistant',
          content: data.reply,
          summary: data.summary || '',
          tips: data.tips || [],
          alerts: data.alerts || [],
          source: data.source || 'unknown',
          reason: data.reason || null,
          model: data.model || null,
          created_at: new Date().toISOString(),
        })

        if (data.context_summary) {
          this.summary = data.context_summary
        }
      } catch (error) {
        this.error = error.response?.data?.message || 'Assistant is unavailable right now.'
        this.statusNotice = 'Assistant request failed. Please try again in a moment.'
        this.messages.push({
          id: nextLocalId('assistant'),
          role: 'assistant',
          content: 'I could not respond right now. Please try again in a moment.',
          summary: '',
          tips: [],
          alerts: [],
          source: 'error',
          created_at: new Date().toISOString(),
        })
      } finally {
        this.sending = false
      }
    },

    togglePanel() {
      this.panelOpen = !this.panelOpen
    },

    openPanel() {
      this.panelOpen = true
    },

    closePanel() {
      this.panelOpen = false
    },

    clearConversation() {
      this.messages = []
      this.error = ''
      this.statusNotice = ''
    },

    async clearConversationOnServer() {
      this.clearConversation()

      try {
        await api.delete('/chatbot/history')
      } catch {
        // Preserve local clear behavior even if server clear fails.
      }
    },
  },
})
