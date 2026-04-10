<template>
  <div class="fixed right-4 sm:right-6 bottom-[9.5rem] sm:bottom-[5.25rem] z-[65] flex flex-col items-end">
    <transition
      enter-active-class="transition-all duration-200 ease-out"
      enter-from-class="opacity-0 translate-y-2 scale-95"
      enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition-all duration-150 ease-in"
      leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 translate-y-2 scale-95"
    >
      <section
        v-if="chat.panelOpen"
        class="mb-3 w-[min(26rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-zinc-700/70 bg-zinc-900/95 text-zinc-100 shadow-2xl shadow-black/40 backdrop-blur"
      >
        <header class="flex items-center justify-between border-b border-zinc-800 px-4 py-3">
          <p class="text-sm font-semibold tracking-wide">AI Money Coach</p>
          <button
            type="button"
            class="rounded-md p-1.5 text-zinc-400 transition-colors hover:bg-zinc-800 hover:text-zinc-100"
            @click="chat.closePanel()"
            aria-label="Close assistant"
          >
            <AppIcon name="x" :size="16" />
          </button>
        </header>

        <div class="p-4 space-y-3">
          <AppAlert v-if="chat.error" variant="error">{{ chat.error }}</AppAlert>
          <AppAlert v-else-if="chat.statusNotice" variant="warning">{{ chat.statusNotice }}</AppAlert>

          <div class="rounded-xl border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-xs text-zinc-300">
            <p class="font-semibold text-zinc-100">Quick summary</p>
            <p v-if="chat.loadingSummary" class="mt-1 text-zinc-400">Loading summary...</p>
            <div v-else-if="chat.summary" class="mt-1 space-y-1">
              <p>Income: {{ formatCurrency(chat.summary.totals.income) }}</p>
              <p>Expenses: {{ formatCurrency(chat.summary.totals.expenses) }}</p>
              <p>Net: {{ formatCurrency(chat.summary.totals.net) }}</p>
            </div>
            <p v-else class="mt-1 text-zinc-400">Summary unavailable.</p>
          </div>

          <div class="h-56 overflow-y-auto rounded-xl border border-zinc-800 bg-zinc-950 p-3 pr-2 space-y-2">
            <div v-if="!chat.hasMessages" class="text-xs text-zinc-400">
              Ask me for saving tips or a spending summary.
            </div>

            <div
              v-for="message in chat.messages"
              :key="message.id"
              :class="[
                'w-fit max-w-[90%] sm:max-w-[84%] rounded-2xl px-3.5 py-2.5 text-xs leading-5 break-words shadow-sm',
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
            </div>
          </div>

          <form class="flex items-center gap-2" @submit.prevent="send">
            <input
              id="assistant-panel-input"
              v-model="draft"
              type="text"
              placeholder="Ask about your spending..."
              class="h-11 flex-1 rounded-md border border-zinc-700 bg-zinc-800 px-3 text-sm text-zinc-100 placeholder-zinc-400 outline-none transition-colors focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/30"
            />
            <AppButton type="submit" size="md" variant="secondary" class="h-11 shrink-0 px-4" :loading="chat.sending">Send</AppButton>
          </form>
        </div>
      </section>
    </transition>

    <button
      v-show="!calculatorOpen"
      type="button"
      class="group flex h-12 w-12 items-center justify-center rounded-full border border-zinc-700 bg-zinc-900 text-zinc-100 shadow-xl shadow-black/40 transition-all hover:scale-105 hover:bg-zinc-800"
      @click="togglePanel"
      aria-label="Toggle AI coach"
    >
      <AppIcon name="message-circle" :size="18" class="transition-transform group-hover:rotate-6" />
    </button>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useChatStore } from '@/stores/chat'
import { formatCurrency } from '@/utils/formatters'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppIcon from '@/components/ui/AppIcon.vue'

const chat = useChatStore()

const draft = ref('')
const calculatorOpen = ref(false)
const expandedMessages = ref({})
const assistantPreviewLength = 180

watch(() => chat.panelOpen, (open) => {
  notifyChatVisibility(open)

  if (open) {
    notifyFloatingToolOpened('chat')

    if (!chat.hasMessages && !chat.loadingHistory) {
      chat.fetchHistory()
    }

    if (!chat.summary && !chat.loadingSummary) {
      chat.fetchSummary(chat.months)
    }
  }
})

onMounted(() => {
  window.addEventListener('floating-tool-opened', handleFloatingToolOpened)
  window.addEventListener('floating-calculator-visibility', handleCalculatorVisibility)
})

onBeforeUnmount(() => {
  window.removeEventListener('floating-tool-opened', handleFloatingToolOpened)
  window.removeEventListener('floating-calculator-visibility', handleCalculatorVisibility)
})

function notifyFloatingToolOpened(tool) {
  window.dispatchEvent(new CustomEvent('floating-tool-opened', {
    detail: { tool },
  }))
}

function notifyChatVisibility(open) {
  window.dispatchEvent(new CustomEvent('floating-chat-visibility', {
    detail: { open },
  }))
}

function handleFloatingToolOpened(event) {
  const openedTool = event?.detail?.tool

  if (openedTool !== 'chat' && chat.panelOpen) {
    chat.closePanel()
  }
}

function handleCalculatorVisibility(event) {
  calculatorOpen.value = Boolean(event?.detail?.open)
}

function togglePanel() {
  chat.togglePanel()
}

async function send() {
  const message = draft.value
  draft.value = ''
  await chat.sendMessage(message)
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
