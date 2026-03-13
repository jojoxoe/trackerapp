<template>
  <div :class="{ dark: isDark }">
    <router-view />
  </div>
</template>

<script setup>
import { useDarkMode } from './composables/useDarkMode'

const { isDark } = useDarkMode()
</script>
