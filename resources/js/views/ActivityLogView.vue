<template>
  <div class="space-y-4">
    <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Activity Log</h2>

    <AppCard :padding="false">
      <div v-if="loading" class="py-12 text-center text-zinc-400">Loading…</div>
      <AppEmptyState v-else-if="!logs.length" title="No activity yet" message="Your activity log will appear here." />
      <div v-else class="divide-y divide-zinc-100 dark:divide-zinc-800">
        <div v-for="log in logs" :key="log.id" class="px-5 py-3">
          <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ log.description }}</p>
          <p class="text-xs text-zinc-400 mt-0.5">{{ log.event }} · {{ formatRelativeDate(log.created_at) }}</p>
        </div>
      </div>
    </AppCard>

    <div v-if="pagination && pagination.last_page > 1" class="flex justify-center gap-2">
      <AppButton v-for="p in pagination.last_page" :key="p" size="sm" :variant="p === pagination.current_page ? 'primary' : 'secondary'" @click="fetchLogs(p)">{{ p }}</AppButton>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/utils/api'
import { formatRelativeDate } from '@/utils/formatters'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'

const logs = ref([])
const pagination = ref(null)
const loading = ref(true)

async function fetchLogs(page = 1) {
  loading.value = true
  const { data } = await api.get('/activity-logs', { params: { page } })
  logs.value = data.data
  pagination.value = data.meta
  loading.value = false
}

onMounted(() => fetchLogs())
</script>
