<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Categories</h2>
      <AppButton @click="openForm()">+ Add Category</AppButton>
    </div>

    <AppCard :padding="false">
      <div v-if="catStore.loading" class="py-12 text-center text-zinc-400">Loading…</div>
      <AppEmptyState v-else-if="!catStore.categories.length" title="No categories" message="Create your first category.">
        <template #action><AppButton size="sm" @click="openForm()">Add Category</AppButton></template>
      </AppEmptyState>
      <div v-else class="divide-y divide-zinc-100 dark:divide-zinc-800">
        <div v-for="c in catStore.categories" :key="c.id" class="flex items-center justify-between px-5 py-3 transition-colors" :class="!c.is_system ? 'hover:bg-zinc-50 dark:hover:bg-zinc-800/50 cursor-pointer' : ''" @click="!c.is_system && openForm(c)">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-8 h-8 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-500 dark:text-zinc-400 flex-shrink-0">
              <AppIcon :name="resolveIcon(c.icon)" :size="16" />
            </div>
            <div class="min-w-0">
              <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ c.name }}</p>
              <p class="text-xs text-zinc-400 capitalize">{{ c.type }}<span v-if="typeof c.transactions_count === 'number'"> · {{ c.transactions_count }} txn</span></p>
            </div>
          </div>
          <div class="flex items-center gap-2 flex-shrink-0">
            <AppBadge v-if="c.is_system" variant="default">System</AppBadge>
            <button v-else @click.stop="openForm(c)" class="p-2 rounded-md text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-700 transition-colors" title="Edit category">
              <AppIcon name="edit" :size="16" />
            </button>
          </div>
        </div>
      </div>
    </AppCard>

    <!-- Form Modal -->
    <AppModal v-model="showForm" :title="editing ? 'Edit Category' : 'Add Category'">
      <form @submit.prevent="handleSave" class="space-y-4">
        <AppAlert v-if="formError" variant="error">{{ formError }}</AppAlert>
        <AppInput v-model="form.name" label="Name" id="cat-name" placeholder="e.g. Groceries" required :error="formErrors.name" />
        <AppSelect v-model="form.type" label="Type" id="cat-type" required :error="formErrors.type">
          <option value="expense">Expense</option>
          <option value="income">Income</option>
          <option value="both">Both</option>
        </AppSelect>
        <div>
          <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Icon</label>
          <div class="grid grid-cols-3 gap-1.5 max-h-48 overflow-y-auto pr-1">
            <button
              v-for="icon in iconOptions"
              :key="icon.name"
              type="button"
              @click="form.icon = icon.name"
              class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs transition-all"
              :class="form.icon === icon.name ? 'bg-white dark:bg-zinc-100 text-zinc-900 ring-2 ring-zinc-400 dark:ring-zinc-300' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 hover:bg-zinc-200 dark:hover:bg-zinc-700'"
            >
              <AppIcon :name="icon.name" :size="16" />
              <span class="truncate">{{ icon.label }}</span>
            </button>
          </div>
        </div>
        <AppInput v-model="form.color" label="Color" id="cat-color" type="color" :error="formErrors.color" />
      </form>
      <template #footer>
        <AppButton v-if="editing && !editing.is_system" variant="danger" size="sm" @click="handleDelete" :loading="deleting">Delete</AppButton>
        <div class="flex-1" />
        <AppButton variant="secondary" @click="showForm = false">Cancel</AppButton>
        <AppButton variant="primary" @click="handleSave" :loading="saving">{{ editing ? 'Update' : 'Save' }}</AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useCategoryStore } from '@/stores/category'
import { resolveIcon } from '@/utils/icons'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppModal from '@/components/ui/AppModal.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppIcon from '@/components/ui/AppIcon.vue'

const catStore = useCategoryStore()
const iconOptions = [
  { name: 'utensils', label: 'Food' },
  { name: 'car', label: 'Transport' },
  { name: 'home-cat', label: 'Home' },
  { name: 'zap', label: 'Utilities' },
  { name: 'film', label: 'Entertainment' },
  { name: 'heart', label: 'Health' },
  { name: 'shopping-bag', label: 'Shopping' },
  { name: 'book', label: 'Education' },
  { name: 'smile', label: 'Personal' },
  { name: 'shield', label: 'Insurance' },
  { name: 'briefcase', label: 'Work' },
  { name: 'code', label: 'Tech' },
  { name: 'trending-up', label: 'Investment' },
  { name: 'building', label: 'Business' },
  { name: 'gift', label: 'Gifts' },
  { name: 'credit-card', label: 'Bills' },
  { name: 'dollar', label: 'Income' },
  { name: 'wallet', label: 'Savings' },
  { name: 'tag', label: 'Other' },
  { name: 'folder', label: 'General' },
  { name: 'repeat', label: 'Recurring' },
  { name: 'star', label: 'Favorites' },
  { name: 'bell', label: 'Reminders' },
  { name: 'bar-chart', label: 'Analytics' },
]
const showForm = ref(false)
const editing = ref(null)
const saving = ref(false)
const deleting = ref(false)
const formError = ref('')
const formErrors = reactive({})

const defaultForm = () => ({ name: '', type: 'expense', icon: 'tag', color: '#71717a' })
const form = reactive(defaultForm())

function openForm(cat = null) {
  formError.value = ''
  Object.keys(formErrors).forEach(k => delete formErrors[k])
  if (cat) {
    editing.value = cat
    Object.assign(form, { name: cat.name, type: cat.type, icon: cat.icon || '', color: cat.color || '#71717a' })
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
    if (editing.value) {
      await catStore.updateCategory(editing.value.id, form)
    } else {
      await catStore.createCategory(form)
    }
    showForm.value = false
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
  if (!confirm('Delete this category?')) return
  deleting.value = true
  try {
    await catStore.deleteCategory(editing.value.id)
    showForm.value = false
  } catch (e) {
    formError.value = e.response?.data?.message || 'Failed to delete.'
  } finally {
    deleting.value = false
  }
}

onMounted(() => catStore.fetchCategories())
</script>
