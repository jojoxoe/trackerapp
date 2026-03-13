<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Recurring Transactions</h2>
      <AppButton @click="openForm()">+ Add Recurring</AppButton>
    </div>

    <AppCard :padding="false">
      <div v-if="store.loading" class="py-12 text-center text-zinc-400">Loading…</div>
      <AppEmptyState v-else-if="!store.recurringTransactions.length" title="No recurring transactions" message="Set up automatic transactions.">
        <template #action><AppButton size="sm" @click="openForm()">Add Recurring</AppButton></template>
      </AppEmptyState>
      <div v-else class="divide-y divide-zinc-100 dark:divide-zinc-800">
        <div v-for="r in store.recurringTransactions" :key="r.id" class="flex items-center justify-between px-5 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 cursor-pointer transition-colors" @click="openForm(r)">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-8 h-8 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-500 dark:text-zinc-400 flex-shrink-0">
              <AppIcon :name="resolveIcon(r.category?.icon)" :size="16" />
            </div>
            <div class="min-w-0">
              <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">{{ r.description }}</p>
              <p class="text-xs text-zinc-400">{{ r.frequency }} · Next: {{ r.next_due_date || '—' }}</p>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span :class="['text-sm font-semibold whitespace-nowrap', r.type === 'income' ? 'text-green-500' : 'text-red-500']">
              {{ r.type === 'income' ? '+' : '-' }}{{ formatCurrency(r.amount) }}
            </span>
            <AppToggle :model-value="r.is_active" @update:model-value="handleToggle(r)" />
          </div>
        </div>
      </div>
    </AppCard>

    <!-- Form Modal -->
    <AppModal v-model="showForm" :title="editing ? 'Edit Recurring' : 'Add Recurring'">
      <form @submit.prevent="handleSave" class="space-y-4">
        <AppAlert v-if="formError" variant="error">{{ formError }}</AppAlert>
        <div class="grid grid-cols-2 gap-3">
          <AppSelect v-model="form.type" label="Type" id="rec-type" required>
            <option value="expense">Expense</option>
            <option value="income">Income</option>
          </AppSelect>
          <AppInput v-model="form.amount" label="Amount" id="rec-amount" type="number" placeholder="0.00" required :error="formErrors.amount" />
        </div>
        <AppInput v-model="form.description" label="Description" id="rec-desc" placeholder="What is it?" required :error="formErrors.description" />
        <div class="grid grid-cols-2 gap-3">
          <AppSelect v-model="form.frequency" label="Frequency" id="rec-freq" required>
            <option value="daily">Daily</option>
            <option value="weekly">Weekly</option>
            <option value="monthly">Monthly</option>
            <option value="yearly">Yearly</option>
          </AppSelect>
          <AppInput v-model="form.next_due_date" label="Start Date" id="rec-start" type="date" required :error="formErrors.next_due_date" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <AppSelect v-model="form.category_id" label="Category" id="rec-cat" placeholder="Select">
            <option value="">None</option>
            <option v-for="c in filteredCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </AppSelect>
          <AppSelect v-model="form.payment_method_id" label="Payment Method" id="rec-pm" placeholder="Select">
            <option value="">None</option>
            <option v-for="m in pmStore.methods" :key="m.id" :value="m.id">{{ m.name }}</option>
          </AppSelect>
        </div>
        <AppInput v-model="form.end_date" label="End Date (optional)" id="rec-end" type="date" />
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
import { ref, reactive, computed, onMounted } from 'vue'
import { useRecurringStore } from '@/stores/recurring'
import { useCategoryStore } from '@/stores/category'
import { usePaymentMethodStore } from '@/stores/paymentMethod'
import { formatCurrency } from '@/utils/formatters'
import { resolveIcon } from '@/utils/icons'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppModal from '@/components/ui/AppModal.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppToggle from '@/components/ui/AppToggle.vue'
import AppIcon from '@/components/ui/AppIcon.vue'

const store = useRecurringStore()
const catStore = useCategoryStore()
const pmStore = usePaymentMethodStore()
const showForm = ref(false)
const editing = ref(null)
const saving = ref(false)
const deleting = ref(false)
const formError = ref('')
const formErrors = reactive({})

const defaultForm = () => ({
  type: 'expense', amount: '', description: '', frequency: 'monthly',
  next_due_date: new Date().toISOString().slice(0, 10), end_date: '',
  category_id: '', payment_method_id: '',
})
const form = reactive(defaultForm())

const filteredCategories = computed(() => {
  if (form.type === 'income') return catStore.incomeCategories
  return catStore.expenseCategories
})

function openForm(rec = null) {
  formError.value = ''
  Object.keys(formErrors).forEach(k => delete formErrors[k])
  if (rec) {
    editing.value = rec
    Object.assign(form, {
      type: rec.type, amount: rec.amount, description: rec.description,
      frequency: rec.frequency, next_due_date: rec.next_due_date || '',
      end_date: rec.end_date || '', category_id: rec.category?.id || '',
      payment_method_id: rec.payment_method?.id || '',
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
    if (!payload.category_id) delete payload.category_id
    if (!payload.payment_method_id) delete payload.payment_method_id
    if (editing.value) {
      await store.updateRecurring(editing.value.id, payload)
    } else {
      await store.createRecurring(payload)
    }
    showForm.value = false
    store.fetchRecurring()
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
  if (!confirm('Delete this recurring transaction?')) return
  deleting.value = true
  try {
    await store.deleteRecurring(editing.value.id)
    showForm.value = false
    store.fetchRecurring()
  } catch (e) {
    formError.value = e.response?.data?.message || 'Failed to delete.'
  } finally {
    deleting.value = false
  }
}

async function handleToggle(r) {
  await store.toggleRecurring(r.id)
}

onMounted(() => {
  store.fetchRecurring()
  catStore.fetchCategories()
  pmStore.fetchMethods()
})
</script>
