<template>
  <div class="space-y-4">
    <section class="rounded-2xl border border-zinc-700/70 bg-zinc-900/95 p-5 text-zinc-100 shadow-2xl shadow-black/20">
      <h2 class="text-lg font-semibold tracking-tight">AI Money Coach</h2>
      <p class="mt-2 text-sm text-zinc-400">
        Ask for spending summaries, savings suggestions, and budget health checks.
      </p>
    </section>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[320px_1fr]">
      <section class="rounded-2xl border border-zinc-700/70 bg-zinc-900/95 p-4 text-zinc-100 shadow-2xl shadow-black/20">
        <h3 class="text-sm font-semibold tracking-wide">Quick Summary</h3>

        <div v-if="chat.loadingSummary" class="mt-3 text-sm text-zinc-400">Loading...</div>
        <div v-else-if="chat.summary" class="mt-3 space-y-2 text-sm">
          <div class="flex items-center justify-between">
            <span class="text-zinc-400">Income</span>
            <span class="font-semibold text-zinc-100">{{ formatCurrency(chat.summary.totals.income) }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-zinc-400">Expenses</span>
            <span class="font-semibold text-zinc-100">{{ formatCurrency(chat.summary.totals.expenses) }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-zinc-400">Net</span>
            <span class="font-semibold text-zinc-100">{{ formatCurrency(chat.summary.totals.net) }}</span>
          </div>

          <div class="border-t border-zinc-800 pt-2">
            <p class="mb-1 text-xs font-semibold text-zinc-400">Alerts</p>
            <p v-if="!chat.summary.alerts.length" class="text-xs text-zinc-500">No active alerts.</p>
            <ul v-else class="space-y-1">
              <li v-for="(alert, index) in chat.summary.alerts" :key="index" class="text-xs text-amber-400">- {{ alert }}</li>
            </ul>
          </div>
        </div>
        <div v-else class="mt-3 text-sm text-zinc-400">No summary available yet.</div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-zinc-700/70 bg-zinc-900/95 text-zinc-100 shadow-2xl shadow-black/20">
        <header class="flex items-center justify-between border-b border-zinc-800 px-4 py-3">
          <h3 class="text-sm font-semibold tracking-wide">Chat</h3>
          <AppButton size="sm" variant="secondary" @click="handleClearConversation">Clear</AppButton>
        </header>

        <div class="p-4 space-y-3">
          <AppAlert v-if="chat.error" variant="error">{{ chat.error }}</AppAlert>
          <AppAlert v-else-if="chat.statusNotice" variant="warning">{{ chat.statusNotice }}</AppAlert>

          <div class="h-[26rem] overflow-y-auto rounded-xl border border-zinc-800 bg-zinc-950 p-3 pr-2 space-y-2">
            <div v-if="!chat.hasMessages" class="text-xs text-zinc-400">
              Try asking:
              <div class="mt-2 flex flex-wrap gap-2">
                <button type="button" class="rounded-md border border-zinc-700 bg-zinc-800 px-2 py-1 text-xs text-zinc-300 transition-colors hover:bg-zinc-700" @click="usePrompt('Summarize my total income and expenses this period.')">Income vs Expenses</button>
                <button type="button" class="rounded-md border border-zinc-700 bg-zinc-800 px-2 py-1 text-xs text-zinc-300 transition-colors hover:bg-zinc-700" @click="usePrompt('Where can I save money this month?')">Savings Tips</button>
                <button type="button" class="rounded-md border border-zinc-700 bg-zinc-800 px-2 py-1 text-xs text-zinc-300 transition-colors hover:bg-zinc-700" @click="usePrompt('Am I over budget?')">Budget Health</button>
              </div>
            </div>

            <div
              v-for="message in chat.messages"
              :key="message.id"
              :class="[
                'w-fit max-w-[90%] sm:max-w-[82%] rounded-2xl px-3.5 py-2.5 text-xs leading-5 break-words shadow-sm',
                message.role === 'user'
                  ? 'ml-auto border border-zinc-200 bg-zinc-100 text-zinc-900'
                  : 'border border-zinc-700/80 bg-zinc-900/90 text-zinc-100'
              ]"
            >
              <p v-if="message.role === 'assistant'" class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-zinc-500">
                AI Coach
              </p>

              <p class="whitespace-pre-wrap">{{ messageDisplayContent(message) }}</p>

              <button
                v-if="isLongAssistantMessage(message)"
                type="button"
                class="mt-2 text-[11px] font-semibold text-zinc-400 transition-colors hover:text-zinc-200"
                @click="toggleMessageExpansion(message.id)"
              >
                {{ isExpanded(message.id) ? 'Show less' : 'Read more' }}
              </button>

              <p v-if="message.summary" class="mt-2 text-[11px] text-zinc-400">
                {{ message.summary }}
              </p>

              <ul v-if="message.tips?.length" class="mt-2 space-y-1 text-[11px] text-zinc-400">
                <li v-for="(tip, index) in message.tips" :key="index">- {{ tip }}</li>
              </ul>

              <ul v-if="message.alerts?.length" class="mt-2 space-y-1 text-[11px] text-amber-400">
                <li v-for="(alert, index) in message.alerts" :key="index">! {{ alert }}</li>
              </ul>

              <p v-if="message.role === 'assistant' && message.source === 'gemini' && message.model" class="mt-2 text-[10px] text-zinc-500">
                Powered by {{ message.model }}
              </p>
            </div>
          </div>

          <form class="flex items-center gap-2" @submit.prevent="send">
            <input
              id="assistant-input"
              v-model="draft"
              type="text"
              placeholder="Ask a money question..."
              class="h-11 flex-1 rounded-md border border-zinc-700 bg-zinc-800 px-3 text-sm text-zinc-100 placeholder-zinc-400 outline-none transition-colors focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/30"
            />
            <AppButton type="submit" size="md" variant="secondary" class="h-11 shrink-0 px-4" :loading="chat.sending">Send</AppButton>
          </form>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useChatStore } from '@/stores/chat'
import { formatCurrency } from '@/utils/formatters'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'

const chat = useChatStore()
const draft = ref('')
const expandedMessages = ref({})
const assistantPreviewLength = 220

onMounted(() => {
  if (!chat.hasMessages && !chat.loadingHistory) {
    chat.fetchHistory()
  }

  if (!chat.summary && !chat.loadingSummary) {
    chat.fetchSummary(chat.months)
  }
})

async function send() {
  const message = draft.value
  draft.value = ''
  await chat.sendMessage(message)
}

function usePrompt(prompt) {
  draft.value = prompt
}

async function handleClearConversation() {
  await chat.clearConversationOnServer()
}

function isLongAssistantMessage(message) {
  return message.role === 'assistant'
    && typeof message.content === 'string'
    && message.content.length > assistantPreviewLength
}

function isExpanded(messageId) {
  return Boolean(expandedMessages.value[messageId])
}

function toggleMessageExpansion(messageId) {
  expandedMessages.value = {
    ...expandedMessages.value,
    [messageId]: !isExpanded(messageId),
  }
}

function messageDisplayContent(message) {
  if (!isLongAssistantMessage(message) || isExpanded(message.id)) {
    return message.content
  }

  return `${String(message.content).slice(0, assistantPreviewLength).trimEnd()}...`
}
</script>
