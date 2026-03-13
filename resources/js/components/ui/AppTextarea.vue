<template>
  <div>
    <label v-if="label" :for="id" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">{{ label }}</label>
    <textarea
      :id="id"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :required="required"
      :rows="rows"
      class="w-full px-3 py-2 text-base bg-white dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 rounded-md text-zinc-900 dark:text-zinc-100 placeholder-zinc-400 dark:placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-zinc-500 focus:border-transparent disabled:opacity-50 disabled:cursor-not-allowed transition-colors resize-vertical"
      @input="$emit('update:modelValue', $event.target.value)"
    />
    <p v-if="error" class="mt-1 text-sm text-red-500">{{ error }}</p>
  </div>
</template>

<script setup>
defineProps({
  modelValue: String,
  label: String,
  placeholder: String,
  id: String,
  disabled: Boolean,
  required: Boolean,
  rows: { type: Number, default: 3 },
  error: String,
})

defineEmits(['update:modelValue'])
</script>
