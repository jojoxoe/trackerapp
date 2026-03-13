<template>
  <div class="space-y-6">
    <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Settings</h2>

    <!-- Profile -->
    <AppCard title="Profile">
      <form @submit.prevent="handleProfileSave" class="space-y-4">
        <AppAlert v-if="profileSuccess" variant="success">Profile updated.</AppAlert>
        <AppAlert v-if="profileError" variant="error">{{ profileError }}</AppAlert>
        <AppInput v-model="profileForm.name" label="Name" id="profile-name" required />
        <AppInput v-model="profileForm.email" label="Email" id="profile-email" type="email" required />
        <AppInput v-model="profileForm.phone" label="Phone" id="profile-phone" placeholder="Optional" />
        <div class="flex justify-end">
          <AppButton type="submit" :loading="profileSaving">Save Profile</AppButton>
        </div>
      </form>
    </AppCard>

    <!-- Preferences -->
    <AppCard title="Preferences">
      <form @submit.prevent="handleSettingsSave" class="space-y-4">
        <AppAlert v-if="settingsSuccess" variant="success">Preferences saved.</AppAlert>
        <AppSelect v-model="settingsForm.default_currency" label="Default Currency" id="pref-currency">
          <option value="PHP">PHP - Philippine Peso</option>
          <option value="USD">USD - US Dollar</option>
          <option value="EUR">EUR - Euro</option>
          <option value="GBP">GBP - British Pound</option>
          <option value="JPY">JPY - Japanese Yen</option>
          <option value="SGD">SGD - Singapore Dollar</option>
          <option value="AUD">AUD - Australian Dollar</option>
        </AppSelect>
        <AppSelect v-model="settingsForm.date_format" label="Date Format" id="pref-date">
          <option value="Y-m-d">YYYY-MM-DD</option>
          <option value="m/d/Y">MM/DD/YYYY</option>
          <option value="d/m/Y">DD/MM/YYYY</option>
        </AppSelect>
        <div class="flex items-center justify-between py-1">
          <label class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Email Notifications</label>
          <AppToggle v-model="settingsForm.email_notifications" />
        </div>
        <div class="flex items-center justify-between py-1">
          <label class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Budget Alerts</label>
          <AppToggle v-model="settingsForm.budget_alerts" />
        </div>
        <div class="flex justify-end">
          <AppButton type="submit" :loading="settingsSaving">Save Preferences</AppButton>
        </div>
      </form>
    </AppCard>

    <!-- Payment Methods -->
    <AppCard title="Payment Methods">
      <template #header>
        <AppButton size="sm" @click="openPmForm()">+ Add</AppButton>
      </template>
      <div v-if="pmStore.loading" class="py-4 text-center text-zinc-400">Loading…</div>
      <div v-else-if="!pmStore.methods.length" class="py-4 text-center text-zinc-400 text-sm">No payment methods yet.</div>
      <div v-else class="space-y-2 mt-2">
        <div v-for="m in pmStore.methods" :key="m.id" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-zinc-50 dark:bg-zinc-800">
          <div>
            <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ m.name }}</p>
            <p class="text-xs text-zinc-400 capitalize">{{ m.type.replace('_', ' ') }}<span v-if="m.is_default"> · Default</span></p>
          </div>
          <div class="flex gap-1">
            <button @click="openPmForm(m)" class="flex items-center gap-1 px-3 h-9 rounded-md text-sm font-medium text-zinc-600 dark:text-zinc-400 hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">
              <AppIcon name="edit" :size="14" />
              Edit
            </button>
            <button @click="deletePm(m.id)" class="flex items-center gap-1 px-3 h-9 rounded-md text-sm font-medium text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
              <AppIcon name="trash" :size="14" />
              Delete
            </button>
          </div>
        </div>
      </div>
    </AppCard>

    <!-- Export -->
    <AppCard title="Export Data">
      <div class="flex gap-3">
        <AppButton variant="secondary" @click="exportData('transactions')" :loading="exporting === 'transactions'">
          <span class="flex items-center gap-2"><AppIcon name="download" :size="14" /> Export Transactions</span>
        </AppButton>
        <AppButton variant="secondary" @click="exportData('report')" :loading="exporting === 'report'">
          <span class="flex items-center gap-2"><AppIcon name="file-text" :size="14" /> Monthly Report</span>
        </AppButton>
      </div>
    </AppCard>

    <!-- PM Modal -->
    <AppModal v-model="showPmForm" :title="editingPm ? 'Edit Payment Method' : 'Add Payment Method'" size="sm">
      <form @submit.prevent="handlePmSave" class="space-y-4">
        <AppInput v-model="pmForm.name" label="Name" id="pm-name" placeholder="e.g. Credit Card" required />
        <AppSelect v-model="pmForm.type" label="Type" id="pm-type" required>
          <option value="cash">Cash</option>
          <option value="credit_card">Credit Card</option>
          <option value="debit_card">Debit Card</option>
          <option value="bank_transfer">Bank Transfer</option>
          <option value="e_wallet">E-Wallet</option>
          <option value="other">Other</option>
        </AppSelect>
        <div class="flex items-center justify-between py-1">
          <label class="text-sm text-zinc-700 dark:text-zinc-300">Set as Default</label>
          <AppToggle v-model="pmForm.is_default" />
        </div>
      </form>
      <template #footer>
        <AppButton variant="secondary" @click="showPmForm = false">Cancel</AppButton>
        <AppButton variant="primary" @click="handlePmSave" :loading="pmSaving">Save</AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import { usePaymentMethodStore } from '@/stores/paymentMethod'
import api from '@/utils/api'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppModal from '@/components/ui/AppModal.vue'
import AppAlert from '@/components/ui/AppAlert.vue'

import AppToggle from '@/components/ui/AppToggle.vue'
import AppIcon from '@/components/ui/AppIcon.vue'

const auth = useAuthStore()
const settingsStore = useSettingsStore()
const pmStore = usePaymentMethodStore()

// Profile
const profileForm = reactive({ name: '', email: '', phone: '' })
const profileSaving = ref(false)
const profileSuccess = ref(false)
const profileError = ref('')

// Settings
const settingsForm = reactive({ default_currency: 'PHP', date_format: 'Y-m-d', email_notifications: true, budget_alerts: true })
const settingsSaving = ref(false)
const settingsSuccess = ref(false)

// Payment method
const showPmForm = ref(false)
const editingPm = ref(null)
const pmForm = reactive({ name: '', type: 'cash', is_default: false })
const pmSaving = ref(false)
const exporting = ref('')

async function handleProfileSave() {
  profileSaving.value = true
  profileSuccess.value = false
  profileError.value = ''
  try {
    await auth.updateProfile(profileForm)
    profileSuccess.value = true
  } catch (e) {
    profileError.value = e.response?.data?.message || 'Failed to update.'
  } finally {
    profileSaving.value = false
  }
}

async function handleSettingsSave() {
  settingsSaving.value = true
  settingsSuccess.value = false
  try {
    await settingsStore.updateSettings(settingsForm)
    settingsSuccess.value = true
  } finally {
    settingsSaving.value = false
  }
}

function openPmForm(m = null) {
  if (m) {
    editingPm.value = m
    Object.assign(pmForm, { name: m.name, type: m.type, is_default: m.is_default })
  } else {
    editingPm.value = null
    Object.assign(pmForm, { name: '', type: 'cash', is_default: false })
  }
  showPmForm.value = true
}

async function handlePmSave() {
  pmSaving.value = true
  try {
    if (editingPm.value) {
      await pmStore.updateMethod(editingPm.value.id, pmForm)
    } else {
      await pmStore.createMethod(pmForm)
    }
    showPmForm.value = false
  } finally {
    pmSaving.value = false
  }
}

async function deletePm(id) {
  if (!confirm('Delete this payment method?')) return
  try {
    await pmStore.deleteMethod(id)
  } catch (e) {
    alert(e.response?.data?.message || 'Failed to delete.')
  }
}

async function exportData(type) {
  exporting.value = type
  try {
    const url = type === 'report' ? '/api/export/monthly-report' : '/api/export/transactions'
    const { data } = await api.get(url, { responseType: 'blob' })
    const blob = new Blob([data], { type: 'text/csv' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.download = type === 'report' ? 'monthly-report.csv' : 'transactions.csv'
    link.click()
    URL.revokeObjectURL(link.href)
  } catch (e) {
    alert('Export failed. Please try again.')
  } finally {
    exporting.value = ''
  }
}

onMounted(async () => {
  if (auth.user) {
    profileForm.name = auth.user.name
    profileForm.email = auth.user.email
    profileForm.phone = auth.user.phone || ''
  }
  await settingsStore.fetchSettings()
  if (settingsStore.settings) {
    Object.assign(settingsForm, {
      default_currency: settingsStore.settings.default_currency || 'PHP',
      date_format: settingsStore.settings.date_format || 'Y-m-d',
      email_notifications: settingsStore.settings.email_notifications ?? true,
      budget_alerts: settingsStore.settings.budget_alerts ?? true,
    })
  }
  pmStore.fetchMethods()
})
</script>
