<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Notifications</h2>
      <AppButton v-if="store.unreadCount > 0" variant="ghost" size="sm" @click="store.markAllAsRead()">Mark all as read</AppButton>
    </div>

    <AppCard :padding="false">
      <div v-if="store.loading" class="py-12 text-center text-zinc-400">Loading…</div>
      <AppEmptyState v-else-if="!store.notifications.length" title="No notifications" message="You're all caught up!" />
      <div v-else class="divide-y divide-zinc-100 dark:divide-zinc-800">
        <div v-for="n in store.notifications" :key="n.id" class="flex items-start gap-3 px-5 py-3 transition-colors" :class="n.read_at ? 'opacity-60' : 'bg-zinc-50 dark:bg-zinc-800/50'">
          <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5" :class="typeClass(n.type)">
            <AppIcon :name="typeIconName(n.type)" :size="14" />
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ n.title }}</p>
            <p v-if="n.message" class="text-xs text-zinc-400 mt-0.5">{{ n.message }}</p>
            <p class="text-xs text-zinc-400 mt-1">{{ formatRelativeDate(n.created_at) }}</p>
          </div>
          <div class="flex items-center gap-1">
            <button v-if="!n.read_at" @click="store.markAsRead(n.id)" class="p-1.5 rounded-md text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-700 transition-colors" title="Mark as read">
              <AppIcon name="check" :size="14" />
            </button>
            <button @click="store.deleteNotification(n.id)" class="p-1.5 rounded-md text-zinc-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors" title="Delete">
              <AppIcon name="x" :size="14" />
            </button>
          </div>
        </div>
      </div>
    </AppCard>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useNotificationStore } from '@/stores/notification'
import { formatRelativeDate } from '@/utils/formatters'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppIcon from '@/components/ui/AppIcon.vue'

const store = useNotificationStore()

function typeIconName(type) {
  const icons = { budget_alert: 'alert-triangle', recurring: 'repeat', system: 'bell' }
  return icons[type] || 'bell'
}

function typeClass(type) {
  if (type === 'budget_alert') return 'bg-yellow-50 dark:bg-yellow-900/20 text-yellow-600 dark:text-yellow-400'
  return 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400'
}

onMounted(() => store.fetchNotifications())
</script>
