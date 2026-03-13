<template>
  <form @submit.prevent="handleSubmit" class="space-y-5">
    <AppAlert v-if="success" variant="success">{{ success }}</AppAlert>
    <AppAlert v-if="error" variant="error">{{ error }}</AppAlert>

    <p class="text-sm text-zinc-400 leading-relaxed">Enter the email address associated with your account and we'll send a link to reset your password.</p>

    <AppInput id="email" v-model="form.email" label="Email" type="email" placeholder="you@example.com" required :error="errors.email" />

    <AppButton type="submit" variant="primary" block :loading="loading">Send reset link</AppButton>

    <p class="text-center text-sm text-zinc-500">
      <router-link :to="{ name: 'login' }" class="text-zinc-300 hover:text-white font-medium transition-colors">&larr; Back to sign in</router-link>
    </p>
  </form>
</template>

<script setup>
import { ref, reactive } from 'vue'
import api, { initCsrf } from '@/utils/api'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppAlert from '@/components/ui/AppAlert.vue'

const form = reactive({ email: '' })
const errors = reactive({ email: '' })
const error = ref('')
const success = ref('')
const loading = ref(false)

async function handleSubmit() {
  error.value = ''
  success.value = ''
  errors.email = ''
  loading.value = true

  try {
    await initCsrf()
    const { data } = await api.post('/forgot-password', form)
    success.value = data.message || 'Reset link sent to your email.'
  } catch (e) {
    if (e.response?.status === 422) {
      errors.email = e.response.data.errors?.email?.[0] || ''
    } else {
      error.value = e.response?.data?.message || 'Something went wrong.'
    }
  } finally {
    loading.value = false
  }
}
</script>
