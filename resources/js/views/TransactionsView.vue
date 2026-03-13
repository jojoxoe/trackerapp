<template>
  <div class="space-y-4">
    <!-- Filters -->
    <AppCard>
      <div class="flex flex-wrap gap-3 items-end">
        <div class="w-28">
          <AppSelect v-model="store.filters.type" label="Type" id="filter-type" placeholder="All">
            <option value="">All</option>
            <option value="income">Income</option>
            <option value="expense">Expense</option>
          </AppSelect>
        </div>
        <div class="w-40">
          <AppSelect v-model="store.filters.category_id" label="Category" id="filter-category" placeholder="All">
            <option value="">All</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </AppSelect>
        </div>
        <div class="flex-1 min-w-[160px]">
          <AppInput v-model="store.filters.search" label="Search" id="filter-search" placeholder="Search transactions…" />
        </div>
        <AppButton variant="secondary" size="sm" @click="resetFilters">Clear</AppButton>
      </div>
    </AppCard>

    <!-- Add Button -->
    <div class="flex justify-end">
      <AppButton @click="openForm()">+ Add Transaction</AppButton>
    </div>

    <!-- List -->
    <AppCard :padding="false">
      <div v-if="store.loading" class="py-12 text-center text-zinc-400">Loading…</div>
      <AppEmptyState v-else-if="!store.transactions.length" title="No transactions" message="Add a transaction to get started.">
        <template #action><AppButton size="sm" @click="openForm()">Add Transaction</AppButton></template>
      </AppEmptyState>
      <div v-else class="divide-y divide-zinc-100 dark:divide-zinc-800">
        <div v-for="t in store.transactions" :key="t.id" class="flex items-center justify-between px-5 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 cursor-pointer transition-colors" @click="openForm(t)">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-8 h-8 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-500 dark:text-zinc-400 flex-shrink-0">
              <AppIcon :name="resolveIcon(t.category?.icon)" :size="16" />
            </div>
            <div class="min-w-0">
              <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">{{ t.description }}</p>
              <p class="text-xs text-zinc-400">{{ t.category?.name }} · {{ formatDate(t.transaction_date) }}</p>
            </div>
          </div>
          <span :class="['text-sm font-semibold whitespace-nowrap ml-3', t.type === 'income' ? 'text-green-500' : 'text-red-500']">
            {{ t.type === 'income' ? '+' : '-' }}{{ formatCurrency(t.amount) }}
          </span>
        </div>
      </div>
    </AppCard>

    <!-- Pagination -->
    <div v-if="store.pagination && store.pagination.last_page > 1" class="flex justify-center gap-2">
      <AppButton v-for="p in store.pagination.last_page" :key="p" size="sm" :variant="p === store.pagination.current_page ? 'primary' : 'secondary'" @click="store.fetchTransactions(p)">{{ p }}</AppButton>
    </div>

    <!-- Form Modal -->
    <AppModal v-model="showForm" :title="editing ? 'Edit Transaction' : 'Add Transaction'">
      <form @submit.prevent="handleSave" class="space-y-4">
        <AppAlert v-if="formError" variant="error">{{ formError }}</AppAlert>

        <div class="grid grid-cols-2 gap-3">
          <AppSelect v-model="form.type" label="Type" id="tx-type" required :error="formErrors.type">
            <option value="expense">Expense</option>
            <option value="income">Income</option>
          </AppSelect>
          <AppInput v-model="form.amount" label="Amount" id="tx-amount" type="number" placeholder="0.00" required :error="formErrors.amount" />
        </div>

        <AppInput v-model="form.description" label="Description" id="tx-desc" placeholder="What was it for?" required :error="formErrors.description" />

        <div class="grid grid-cols-2 gap-3">
          <AppSelect v-model="form.category_id" label="Category" id="tx-cat" placeholder="Select">
            <option value="">None</option>
            <option v-for="c in filteredCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </AppSelect>
          <AppSelect v-model="form.payment_method_id" label="Payment Method" id="tx-pm" placeholder="Select">
            <option value="">None</option>
            <option v-for="m in pmStore.methods" :key="m.id" :value="m.id">{{ m.name }}</option>
          </AppSelect>
        </div>

        <AppInput v-model="form.transaction_date" label="Date" id="tx-date" type="date" required :error="formErrors.transaction_date" />
        <AppTextarea v-model="form.notes" label="Notes" id="tx-notes" placeholder="Optional notes…" />
        <AppInput v-model="form.location" label="Location" id="tx-location" placeholder="Optional location" />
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
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useTransactionStore } from '@/stores/transaction'
import { useCategoryStore } from '@/stores/category'
import { usePaymentMethodStore } from '@/stores/paymentMethod'
import { formatCurrency, formatDate } from '@/utils/formatters'
import { resolveIcon } from '@/utils/icons'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTextarea from '@/components/ui/AppTextarea.vue'
import AppModal from '@/components/ui/AppModal.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppIcon from '@/components/ui/AppIcon.vue'

const store = useTransactionStore()
const catStore = useCategoryStore()
const pmStore = usePaymentMethodStore()

const showForm = ref(false)
const editing = ref(null)
const saving = ref(false)
const deleting = ref(false)
const formError = ref('')
const formErrors = reactive({})

const defaultForm = () => ({
  type: 'expense',
  amount: '',
  description: '',
  category_id: '',
  payment_method_id: '',
  transaction_date: new Date().toISOString().slice(0, 10),
  notes: '',
  location: '',
})

const form = reactive(defaultForm())

const categories = computed(() => catStore.categories)
const filteredCategories = computed(() => {
  if (form.type === 'income') return catStore.incomeCategories
  return catStore.expenseCategories
})

function openForm(transaction = null) {
  formError.value = ''
  Object.keys(formErrors).forEach(k => delete formErrors[k])
  if (transaction) {
    editing.value = transaction
    Object.assign(form, {
      type: transaction.type,
      amount: transaction.amount,
      description: transaction.description,
      category_id: transaction.category?.id || '',
      payment_method_id: transaction.payment_method?.id || '',
      transaction_date: transaction.transaction_date,
      notes: transaction.notes || '',
      location: transaction.location || '',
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
    if (!payload.category_id) delete payload.category_id
    if (!payload.payment_method_id) delete payload.payment_method_id
    if (editing.value) {
      await store.updateTransaction(editing.value.id, payload)
    } else {
      await store.createTransaction(payload)
    }
    showForm.value = false
    store.fetchTransactions()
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
  if (!confirm('Delete this transaction?')) return
  deleting.value = true
  try {
    await store.deleteTransaction(editing.value.id)
    showForm.value = false
    store.fetchTransactions()
  } catch (e) {
    formError.value = e.response?.data?.message || 'Failed to delete.'
  } finally {
    deleting.value = false
  }
}

function resetFilters() {
  store.filters.type = ''
  store.filters.category_id = ''
  store.filters.search = ''
  store.fetchTransactions()
}

let debounceTimer
watch(() => store.filters, () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => store.fetchTransactions(), 300)
}, { deep: true })

onMounted(() => {
  store.fetchTransactions()
  catStore.fetchCategories()
  pmStore.fetchMethods()
})
</script>
