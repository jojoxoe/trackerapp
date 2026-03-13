<template>
  <form @submit.prevent="handleSubmit" class="space-y-5">
    <AppAlert v-if="success" variant="success">{{ success }}</AppAlert>
    <AppAlert v-if="error" variant="error">{{ error }}</AppAlert>

    <p class="text-sm text-zinc-400 leading-relaxed">Choose a strong new password for your account.</p>

    <AppInput id="email" v-model="form.email" label="Email" type="email" placeholder="you@example.com" required :error="errors.email" />
    <AppInput id="password" v-model="form.password" label="New Password" type="password" placeholder="••••••••" required :error="errors.password" />
    <AppInput id="password_confirmation" v-model="form.password_confirmation" label="Confirm Password" type="password" placeholder="••••••••" required />

    <AppButton type="submit" variant="primary" block :loading="loading">Reset Password</AppButton>

    <p class="text-center text-sm text-zinc-500">
      <router-link :to="{ name: 'login' }" class="text-zinc-300 hover:text-white font-medium transition-colors">&larr; Back to sign in</router-link>
    </p>
  </form>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { initCsrf } from '@/utils/api'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppAlert from '@/components/ui/AppAlert.vue'

const route = useRoute()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
  password_confirmation: '',
  token: '',
})

const errors = reactive({ email: '', password: '' })
const error = ref('')
const success = ref('')
const loading = ref(false)

onMounted(() => {
  form.token = route.query.token || ''
  form.email = route.query.email || ''
})

async function handleSubmit() {
  error.value = ''
  success.value = ''
  errors.email = ''
  errors.password = ''
  loading.value = true

  try {
    await initCsrf()
    const { data } = await api.post('/reset-password', form)
    success.value = data.message || 'Password reset successfully.'
    setTimeout(() => router.push({ name: 'login' }), 2000)
  } catch (e) {
    if (e.response?.status === 422) {
      errors.email = e.response.data.errors?.email?.[0] || ''
      errors.password = e.response.data.errors?.password?.[0] || ''
    } else {
      error.value = e.response?.data?.message || 'Something went wrong.'
    }
  } finally {
    loading.value = false
  }
}
</script>
