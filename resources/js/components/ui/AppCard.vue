<template>
  <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-lg" :class="[padding ? 'p-5' : '', clickable ? 'cursor-pointer hover:border-zinc-300 dark:hover:border-zinc-700 transition-colors' : '']" @click="$emit('click')">
    <div v-if="title || $slots.header" class="flex items-center justify-between" :class="[padding ? '' : 'px-5 pt-5']">
      <h3 v-if="title" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ title }}</h3>
      <slot name="header" />
    </div>
    <div :class="[title && padding ? 'mt-3' : '', !padding && title ? 'px-5 pb-5 mt-3' : '']">
      <slot />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: String,
  padding: { type: Boolean, default: true },
  clickable: Boolean,
})

defineEmits(['click'])
</script>
