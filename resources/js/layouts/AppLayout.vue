<template>
  <div class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100">
    <!-- Desktop Sidebar -->
    <aside class="hidden lg:fixed lg:inset-y-0 lg:flex lg:w-60 lg:flex-col">
      <div class="flex flex-col flex-1 bg-white dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-800">
        <div class="flex items-center h-16 px-6 border-b border-zinc-200 dark:border-zinc-800">
          <h1 class="text-lg font-bold tracking-tight">Expense Tracker</h1>
        </div>
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
          <SidebarLink to="/" icon="home" label="Dashboard" />
          <SidebarLink to="/transactions" icon="arrow-left-right" label="Transactions" />
          <SidebarLink to="/categories" icon="tag" label="Categories" />
          <SidebarLink to="/budgets" icon="wallet" label="Budgets" />
          <SidebarLink to="/recurring" icon="repeat" label="Recurring" />
          <SidebarLink to="/analytics" icon="bar-chart" label="Analytics" />
          <SidebarLink to="/assistant" icon="star" label="AI Coach" />
          <div class="pt-4 mt-4 border-t border-zinc-200 dark:border-zinc-800">
            <SidebarLink to="/notifications" icon="bell" label="Notifications" :badge="unreadCount" />
            <SidebarLink to="/settings" icon="settings" label="Settings" />
            <SidebarLink to="/activity" icon="activity" label="Activity Log" />
          </div>
        </nav>
        <div class="p-4 border-t border-zinc-200 dark:border-zinc-800">
          <button @click="handleLogout" class="flex items-center gap-3 w-full text-left text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 transition-colors duration-150 px-3 py-2 rounded-md hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <AppIcon name="log-out" :size="18" />
            Sign Out
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
    <div class="lg:pl-60">
      <!-- Top Bar -->
      <header class="sticky top-0 z-10 flex items-center justify-between h-16 px-4 sm:px-6 bg-white/80 dark:bg-zinc-900/80 backdrop-blur-sm border-b border-zinc-200 dark:border-zinc-800">
        <div class="flex-1">
          <h2 class="text-lg font-semibold">{{ pageTitle }}</h2>
        </div>
        <div class="flex items-center gap-1">
          <button @click="toggleDark" class="p-2 rounded-md hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors duration-150 text-zinc-500 dark:text-zinc-400">
            <AppIcon v-if="isDark" name="sun" :size="18" />
            <AppIcon v-else name="moon" :size="18" />
          </button>
          <router-link to="/notifications" class="relative p-2 rounded-md hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors duration-150 text-zinc-500 dark:text-zinc-400">
            <AppIcon name="bell" :size="18" />
            <span v-if="unreadCount" class="absolute top-1 right-1 w-4 h-4 text-[10px] font-bold bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 rounded-full flex items-center justify-center">{{ unreadCount }}</span>
          </router-link>
        </div>
      </header>

      <!-- Page Content -->
      <main class="p-4 sm:p-6 pb-24 lg:pb-6">
        <router-view />
      </main>
    </div>

    <!-- Mobile Bottom Nav -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-20 bg-white dark:bg-zinc-900 border-t border-zinc-200 dark:border-zinc-800 safe-area-pb">
      <div class="flex items-center justify-around h-16">
        <BottomTab to="/" icon="home" label="Home" />
        <BottomTab to="/transactions" icon="arrow-left-right" label="Transactions" />
        <BottomTab to="/categories" icon="tag" label="Categories" />
        <BottomTab to="/analytics" icon="bar-chart" label="Analytics" />
        <BottomTab to="/more" icon="menu" label="More" />
      </div>
    </nav>

    <!-- Logout Confirmation Modal -->
    <AppModal v-model="showLogoutModal" title="Sign Out" size="sm">
      <p class="text-sm text-zinc-600 dark:text-zinc-400">Are you sure you want to sign out?</p>
      <template #footer>
        <button @click="showLogoutModal = false" class="px-4 py-2 text-sm font-medium text-zinc-700 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 rounded-md hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">Cancel</button>
        <button @click="confirmLogout" class="px-4 py-2 text-sm font-medium text-white bg-zinc-900 dark:bg-zinc-100 dark:text-zinc-900 rounded-md hover:bg-zinc-800 dark:hover:bg-zinc-200 transition-colors">Sign Out</button>
      </template>
    </AppModal>

    <ChatAssistantPanel v-if="route.name !== 'assistant'" />
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useNotificationStore } from '../stores/notification'
import { useDarkMode } from '../composables/useDarkMode'
import SidebarLink from '../components/navigation/SidebarLink.vue'
import BottomTab from '../components/navigation/BottomTab.vue'
import ChatAssistantPanel from '../components/chat/ChatAssistantPanel.vue'
import AppIcon from '../components/ui/AppIcon.vue'
import AppModal from '../components/ui/AppModal.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const notifications = useNotificationStore()
const { isDark, toggle: toggleDark } = useDarkMode()

notifications.fetchNotifications()

const unreadCount = computed(() => notifications.unreadCount)

const pageTitles = {
  dashboard: 'Dashboard',
  transactions: 'Transactions',
  'transactions.create': 'New Transaction',
  'transactions.edit': 'Edit Transaction',
  categories: 'Categories',
  'categories.create': 'New Category',
  'categories.edit': 'Edit Category',
  budgets: 'Budgets',
  'budgets.create': 'New Budget',
  'budgets.edit': 'Edit Budget',
  recurring: 'Recurring',
  'recurring.create': 'New Recurring',
  'recurring.edit': 'Edit Recurring',
  analytics: 'Analytics',
  assistant: 'AI Coach',
  notifications: 'Notifications',
  settings: 'Settings',
  activity: 'Activity Log',
  more: 'More',
}

const pageTitle = computed(() => pageTitles[route.name] || 'Expense Tracker')

const showLogoutModal = ref(false)

function handleLogout() {
  showLogoutModal.value = true
}

async function confirmLogout() {
  showLogoutModal.value = false
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<style scoped>
.safe-area-pb {
  padding-bottom: env(safe-area-inset-bottom);
}
</style>
