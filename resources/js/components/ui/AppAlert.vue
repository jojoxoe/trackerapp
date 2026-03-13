<template>
  <div :class="['px-3 py-2 rounded-md text-sm', variantClass]" role="alert">
    <slot />
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  variant: { type: String, default: 'info' },
})

const variantClass = computed(() => ({
  info: 'bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300',
  success: 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400',
  warning: 'bg-yellow-50 dark:bg-yellow-900/20 text-yellow-700 dark:text-yellow-400',
  error: 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400',
}[props.variant]))
</script>
