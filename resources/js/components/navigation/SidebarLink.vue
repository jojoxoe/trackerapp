<template>
  <router-link :to="to" :class="['flex items-center gap-3 px-3 py-2 text-sm rounded-md transition-colors duration-150', isActive ? 'bg-zinc-100 dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 font-medium' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800']">
    <AppIcon :name="icon" :size="18" class="flex-shrink-0" />
    <span class="flex-1">{{ label }}</span>
    <span v-if="badge" class="ml-auto px-1.5 py-0.5 text-[10px] font-bold bg-zinc-200 dark:bg-zinc-700 rounded-full">{{ badge }}</span>
  </router-link>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppIcon from '../ui/AppIcon.vue'

const props = defineProps({
  to: String,
  icon: String,
  label: String,
  badge: { type: Number, default: 0 },
})

const route = useRoute()
const isActive = computed(() => {
  if (props.to === '/') return route.path === '/'
  return route.path.startsWith(props.to)
})
</script>
