<template>
  <div class="text-center py-12">
    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-400">
      <AppIcon :name="icon" :size="24" />
    </div>
    <h3 class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ title }}</h3>
    <p v-if="message" class="mt-1 text-sm text-zinc-500">{{ message }}</p>
    <div v-if="$slots.action" class="mt-4">
      <slot name="action" />
    </div>
  </div>
</template>

<script setup>
import AppIcon from './AppIcon.vue'

defineProps({
  icon: { type: String, default: 'inbox' },
  title: { type: String, default: 'Nothing here yet' },
  message: String,
})
</script>
