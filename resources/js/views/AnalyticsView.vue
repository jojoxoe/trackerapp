<template>
  <div class="space-y-6">
    <!-- Income vs Expense Trend -->
    <AppCard title="Monthly Trend">
      <div v-if="trendLoading" class="py-8 text-center text-zinc-400">Loading…</div>
      <div v-else class="h-64">
        <Bar v-if="trendData" :data="trendData" :options="chartOptions" />
      </div>
    </AppCard>

    <!-- Category Breakdown -->
    <AppCard title="Category Breakdown">
      <template #header>
        <div class="flex gap-2">
          <AppSelect v-model="breakdownType" id="bd-type" class="w-28">
            <option value="expense">Expense</option>
            <option value="income">Income</option>
          </AppSelect>
        </div>
      </template>
      <div v-if="breakdownLoading" class="py-8 text-center text-zinc-400">Loading…</div>
      <div v-else-if="!breakdownItems.length" class="py-8 text-center text-zinc-400">No data for this period.</div>
      <div v-else>
        <div class="h-48 flex justify-center mb-4">
          <Doughnut :data="breakdownChartData" :options="doughnutOptions" />
        </div>
        <div class="space-y-2">
          <div v-for="item in breakdownItems" :key="item.name" class="flex items-center justify-between">
            <div class="flex items-center gap-2">
              <div class="w-3 h-3 rounded-full" :style="{ backgroundColor: item.color || '#71717a' }" />
              <span class="text-sm text-zinc-700 dark:text-zinc-300">{{ item.icon }} {{ item.name }}</span>
            </div>
            <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(item.total) }}</span>
          </div>
        </div>
      </div>
    </AppCard>

    <!-- Income vs Expense Comparison -->
    <AppCard title="Income vs Expense">
      <div v-if="comparisonLoading" class="py-8 text-center text-zinc-400">Loading…</div>
      <div v-else class="h-64">
        <Bar v-if="comparisonData" :data="comparisonData" :options="chartOptions" />
      </div>
    </AppCard>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Bar, Doughnut } from 'vue-chartjs'
import { Chart as ChartJS, CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend } from 'chart.js'
import api from '@/utils/api'
import { formatCurrency } from '@/utils/formatters'
import AppCard from '@/components/ui/AppCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'

ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend)

const trendLoading = ref(true)
const breakdownLoading = ref(true)
const comparisonLoading = ref(true)
const trendData = ref(null)
const comparisonData = ref(null)
const breakdownItems = ref([])
const breakdownType = ref('expense')

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { position: 'bottom', labels: { color: '#a1a1aa', boxWidth: 12 } } },
  scales: {
    x: { ticks: { color: '#a1a1aa' }, grid: { color: '#27272a' } },
    y: { ticks: { color: '#a1a1aa' }, grid: { color: '#27272a' } },
  },
}

const doughnutOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  cutout: '65%',
}

const breakdownChartData = computed(() => ({
  labels: breakdownItems.value.map(i => i.name),
  datasets: [{
    data: breakdownItems.value.map(i => i.total),
    backgroundColor: breakdownItems.value.map(i => i.color || '#71717a'),
    borderWidth: 0,
  }],
}))

async function loadTrend() {
  trendLoading.value = true
  const { data } = await api.get('/analytics/monthly-trend', { params: { months: 12 } })
  trendData.value = {
    labels: data.trend.map(t => t.month),
    datasets: [
      { label: 'Income', data: data.trend.map(t => t.income), backgroundColor: '#a1a1aa' },
      { label: 'Expense', data: data.trend.map(t => t.expense), backgroundColor: '#3f3f46' },
    ],
  }
  trendLoading.value = false
}

async function loadBreakdown() {
  breakdownLoading.value = true
  try {
    const { data } = await api.get('/analytics/category-breakdown', { params: { type: breakdownType.value } })
    breakdownItems.value = data.breakdown
  } catch {
    breakdownItems.value = []
  } finally {
    breakdownLoading.value = false
  }
}

async function loadComparison() {
  comparisonLoading.value = true
  const { data } = await api.get('/analytics/income-vs-expense', { params: { months: 6 } })
  comparisonData.value = {
    labels: data.comparison.map(c => c.month),
    datasets: [
      { label: 'Income', data: data.comparison.map(c => c.income), backgroundColor: '#a1a1aa' },
      { label: 'Expense', data: data.comparison.map(c => c.expense), backgroundColor: '#3f3f46' },
    ],
  }
  comparisonLoading.value = false
}

watch(breakdownType, () => loadBreakdown())

onMounted(() => {
  loadTrend()
  loadBreakdown()
  loadComparison()
})
</script>
