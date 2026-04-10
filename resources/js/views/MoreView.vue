<template>
  <div class="space-y-1">
    <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100 mb-4">More</h2>

    <router-link v-for="item in menuItems" :key="item.to" :to="item.to" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
      <div class="w-8 h-8 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-500 dark:text-zinc-400">
        <AppIcon :name="item.icon" :size="16" />
      </div>
      <span class="flex-1 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ item.label }}</span>
      <AppIcon name="chevron-right" :size="16" class="text-zinc-300 dark:text-zinc-600" />
    </router-link>

    <div class="pt-4 mt-4 border-t border-zinc-200 dark:border-zinc-800">
      <button @click="handleLogout" class="flex items-center gap-3 w-full px-4 py-3 rounded-lg hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
        <div class="w-8 h-8 rounded-full bg-red-50 dark:bg-red-900/20 flex items-center justify-center text-red-500">
          <AppIcon name="log-out" :size="16" />
        </div>
        <span class="flex-1 text-left text-sm font-medium text-red-500">Sign Out</span>
      </button>
    </div>

    <!-- Logout Confirmation Modal -->
    <AppModal v-model="showLogoutModal" title="Sign Out" size="sm">
      <p class="text-sm text-zinc-600 dark:text-zinc-400">Are you sure you want to sign out?</p>
      <template #footer>
        <button @click="showLogoutModal = false" class="px-4 py-2 text-sm font-medium text-zinc-700 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 rounded-md hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">Cancel</button>
        <button @click="confirmLogout" class="px-4 py-2 text-sm font-medium text-white bg-zinc-900 dark:bg-zinc-100 dark:text-zinc-900 rounded-md hover:bg-zinc-800 dark:hover:bg-zinc-200 transition-colors">Sign Out</button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppIcon from '@/components/ui/AppIcon.vue'
import AppModal from '@/components/ui/AppModal.vue'

const router = useRouter()
const auth = useAuthStore()

const showLogoutModal = ref(false)

const menuItems = [
  { to: '/assistant', icon: 'star', label: 'AI Coach' },
  { to: '/budgets', icon: 'wallet', label: 'Budgets' },
  { to: '/recurring', icon: 'repeat', label: 'Recurring Transactions' },
  { to: '/notifications', icon: 'bell', label: 'Notifications' },
  { to: '/settings', icon: 'settings', label: 'Settings' },
  { to: '/activity', icon: 'activity', label: 'Activity Log' },
]

function handleLogout() {
  showLogoutModal.value = true
}

async function confirmLogout() {
  showLogoutModal.value = false
  await auth.logout()
  router.push({ name: 'login' })
}
</script>
