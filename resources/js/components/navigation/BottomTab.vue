<template>
  <router-link :to="to" :class="['flex flex-col items-center justify-center gap-0.5 text-[10px] transition-colors duration-150 pt-1 pb-[env(safe-area-inset-bottom)]', isActive ? 'text-zinc-900 dark:text-zinc-100 font-medium' : 'text-zinc-400 dark:text-zinc-500']">
    <AppIcon :name="icon" :size="20" />
    <span>{{ label }}</span>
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
})

const route = useRoute()
const isActive = computed(() => {
  if (props.to === '/') return route.path === '/'
  return route.path.startsWith(props.to)
})
</script>
