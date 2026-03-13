<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Budgets</h2>
      <AppButton @click="openForm()">+ Add Budget</AppButton>
    </div>

    <AppCard :padding="false">
      <div v-if="budgetStore.loading" class="py-12 text-center text-zinc-400">Loading…</div>
      <AppEmptyState v-else-if="!budgetStore.budgets.length" title="No budgets" message="Create a budget to track your spending.">
        <template #action><AppButton size="sm" @click="openForm()">Add Budget</AppButton></template>
      </AppEmptyState>
      <div v-else class="divide-y divide-zinc-100 dark:divide-zinc-800">
        <div v-for="b in budgetStore.budgets" :key="b.id" class="px-5 py-4 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 cursor-pointer transition-colors" @click="openForm(b)">
          <div class="flex items-center justify-between mb-2">
            <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ b.name }}</p>
            <span class="text-sm text-zinc-500">{{ formatCurrency(b.spent || 0) }} / {{ formatCurrency(b.amount) }}</span>
          </div>
          <div class="w-full h-2 bg-zinc-200 dark:bg-zinc-700 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all duration-300" :class="budgetBarClass(b)" :style="{ width: budgetPercent(b) + '%' }" />
          </div>
          <div class="flex items-center justify-between mt-1">
            <span class="text-xs text-zinc-400">{{ b.period }}</span>
            <span class="text-xs" :class="budgetPercent(b) > 90 ? 'text-red-500' : 'text-zinc-400'">{{ budgetPercent(b).toFixed(0) }}%</span>
          </div>
        </div>
      </div>
    </AppCard>

    <!-- Form Modal -->
    <AppModal v-model="showForm" :title="editing ? 'Edit Budget' : 'Add Budget'" size="md">
      <form @submit.prevent="handleSave" class="space-y-4">
        <AppAlert v-if="formError" variant="error">{{ formError }}</AppAlert>
        <AppInput v-model="form.name" label="Name" id="bud-name" placeholder="e.g. Monthly Groceries" required :error="formErrors.name" />
        <AppInput v-model="form.amount" label="Budget Amount" id="bud-amount" type="number" placeholder="0.00" required :error="formErrors.amount" />
        <AppSelect v-model="form.period" label="Period" id="bud-period" required :error="formErrors.period">
          <option value="weekly">Weekly</option>
          <option value="monthly">Monthly</option>
          <option value="yearly">Yearly</option>
          <option value="custom">Custom</option>
        </AppSelect>
        <div class="grid grid-cols-2 gap-3">
          <AppInput v-model="form.start_date" label="Start Date" id="bud-start" type="date" required :error="formErrors.start_date" />
          <AppInput v-model="form.end_date" label="End Date" id="bud-end" type="date" :error="formErrors.end_date" />
        </div>
        <div>
          <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Categories</label>
          <div class="flex flex-wrap gap-2">
            <label v-for="c in catStore.expenseCategories" :key="c.id" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs cursor-pointer transition-colors border" :class="form.categories.includes(c.id) ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 border-transparent' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700'">
              <input type="checkbox" :value="c.id" v-model="form.categories" class="sr-only" />
              {{ c.name }}
            </label>
          </div>
        </div>
      </form>
      <template #footer>
        <AppButton v-if="editing" variant="danger" size="sm" @click="handleDelete" :loading="deleting">Delete</AppButton>
        <div class="flex-1" />
        <AppButton variant="secondary" @click="showForm = false">Cancel</AppButton>
        <AppButton variant="primary" @click="handleSave" :loading="saving">{{ editing ? 'Update' : 'Save' }}</AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useBudgetStore } from '@/stores/budget'
import { useCategoryStore } from '@/stores/category'
import { formatCurrency } from '@/utils/formatters'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppModal from '@/components/ui/AppModal.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'

const budgetStore = useBudgetStore()
const catStore = useCategoryStore()
const showForm = ref(false)
const editing = ref(null)
const saving = ref(false)
const deleting = ref(false)
const formError = ref('')
const formErrors = reactive({})

const defaultForm = () => ({
  name: '', amount: '', period: 'monthly',
  start_date: new Date().toISOString().slice(0, 10), end_date: '', categories: [],
})
const form = reactive(defaultForm())

function budgetPercent(b) {
  if (!b.amount) return 0
  return Math.min(100, ((b.spent || 0) / b.amount) * 100)
}

function budgetBarClass(b) {
  const pct = budgetPercent(b)
  if (pct > 90) return 'bg-red-500'
  if (pct > 70) return 'bg-yellow-500'
  return 'bg-zinc-900 dark:bg-zinc-100'
}

function openForm(budget = null) {
  formError.value = ''
  Object.keys(formErrors).forEach(k => delete formErrors[k])
  if (budget) {
    editing.value = budget
    Object.assign(form, {
      name: budget.name, amount: budget.amount, period: budget.period,
      start_date: budget.start_date, end_date: budget.end_date || '',
      categories: (budget.categories || []).map(c => c.id),
    })
  } else {
    editing.value = null
    Object.assign(form, defaultForm())
  }
  showForm.value = true
}

async function handleSave() {
  formError.value = ''
  Object.keys(formErrors).forEach(k => delete formErrors[k])
  saving.value = true
  try {
    const payload = { ...form }
    if (!payload.end_date) delete payload.end_date
    if (editing.value) {
      await budgetStore.updateBudget(editing.value.id, payload)
    } else {
      await budgetStore.createBudget(payload)
    }
    showForm.value = false
    budgetStore.fetchBudgets()
  } catch (e) {
    if (e.response?.status === 422) {
      const errs = e.response.data.errors || {}
      Object.keys(errs).forEach(k => formErrors[k] = errs[k][0])
    } else {
      formError.value = e.response?.data?.message || 'Failed to save.'
    }
  } finally {
    saving.value = false
  }
}

async function handleDelete() {
  if (!editing.value) return
  if (!confirm('Delete this budget?')) return
  deleting.value = true
  try {
    await budgetStore.deleteBudget(editing.value.id)
    showForm.value = false
    budgetStore.fetchBudgets()
  } catch (e) {
    formError.value = e.response?.data?.message || 'Failed to delete.'
  } finally {
    deleting.value = false
  }
}

onMounted(() => {
  budgetStore.fetchBudgets()
  catStore.fetchCategories()
})
</script>
