<template>
  <div :class="{ dark: isDark }">
    <router-view />
    <FloatingCalculator v-if="auth.isAuthenticated" />
  </div>
</template>

<script setup>
import { useDarkMode } from './composables/useDarkMode'
import { useAuthStore } from './stores/auth'
import FloatingCalculator from './components/ui/FloatingCalculator.vue'

const { isDark } = useDarkMode()
const auth = useAuthStore()
</script>
