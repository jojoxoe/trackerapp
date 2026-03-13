<template>
  <div class="space-y-6">
    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <AppCard v-for="card in summaryCards" :key="card.label">
        <p class="text-xs text-zinc-500 dark:text-zinc-400 uppercase tracking-wide">{{ card.label }}</p>
        <p class="mt-1 text-xl font-bold text-zinc-900 dark:text-zinc-100">{{ card.value }}</p>
      </AppCard>
    </div>

    <!-- Budget Progress -->
    <AppCard v-if="summary" title="Budget">
      <div class="mt-1">
        <div class="flex justify-between text-sm mb-1">
          <span class="text-zinc-500 dark:text-zinc-400">{{ formatCurrency(summary.total_budget_spent) }} spent</span>
          <span class="text-zinc-500 dark:text-zinc-400">{{ formatCurrency(summary.total_budget) }} total</span>
        </div>
        <div class="w-full h-2 bg-zinc-200 dark:bg-zinc-700 rounded-full overflow-hidden">
          <div class="h-full bg-zinc-900 dark:bg-zinc-100 rounded-full transition-all duration-500" :style="{ width: budgetPercent + '%' }" />
        </div>
      </div>
    </AppCard>

    <!-- Recent Transactions -->
    <AppCard title="Recent Transactions">
      <template #header>
        <router-link to="/transactions" class="text-xs text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300 transition-colors">View all →</router-link>
      </template>
      <div v-if="recentLoading" class="py-8 text-center text-zinc-400">Loading…</div>
      <AppEmptyState v-else-if="!recentTransactions.length" title="No transactions yet" message="Add your first transaction to get started.">
        <template #action><router-link to="/transactions" class="text-sm text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300 underline">Add Transaction</router-link></template>
      </AppEmptyState>
      <div v-else class="divide-y divide-zinc-100 dark:divide-zinc-800 -mx-5">
        <div v-for="t in recentTransactions" :key="t.id" class="flex items-center justify-between px-5 py-3">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-8 h-8 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-500 dark:text-zinc-400 flex-shrink-0">
              <AppIcon :name="resolveIcon(t.category?.icon)" :size="16" />
            </div>
            <div class="min-w-0">
              <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">{{ t.description || t.category?.name || 'Transaction' }}</p>
              <p class="text-xs text-zinc-400">{{ formatDate(t.transaction_date) }}</p>
            </div>
          </div>
          <span :class="['text-sm font-semibold whitespace-nowrap', t.type === 'income' ? 'text-green-500' : 'text-red-500']">
            {{ t.type === 'income' ? '+' : '-' }}{{ formatCurrency(t.amount) }}
          </span>
        </div>
      </div>
    </AppCard>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/utils/api'
import { formatCurrency, formatDate } from '@/utils/formatters'
import { resolveIcon } from '@/utils/icons'
import AppCard from '@/components/ui/AppCard.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppIcon from '@/components/ui/AppIcon.vue'

const summary = ref(null)
const recentTransactions = ref([])
const recentLoading = ref(true)

const summaryCards = computed(() => {
  if (!summary.value) return []
  return [
    { label: 'Balance', value: formatCurrency(summary.value.balance) },
    { label: 'Income', value: formatCurrency(summary.value.monthly_income) },
    { label: 'Expenses', value: formatCurrency(summary.value.monthly_expenses) },
    { label: 'Budget Left', value: formatCurrency(summary.value.budget_remaining) },
  ]
})

const budgetPercent = computed(() => {
  if (!summary.value || !summary.value.total_budget) return 0
  return Math.min(100, (summary.value.total_budget_spent / summary.value.total_budget) * 100)
})

onMounted(async () => {
  const [summaryRes, recentRes] = await Promise.all([
    api.get('/dashboard/summary'),
    api.get('/dashboard/recent'),
  ])
  summary.value = summaryRes.data
  recentTransactions.value = recentRes.data.transactions
  recentLoading.value = false
})
</script>
