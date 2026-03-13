<template>
  <form @submit.prevent="handleLogin" class="space-y-5">
    <AppAlert v-if="error" variant="error">{{ error }}</AppAlert>

    <AppInput id="email" v-model="form.email" label="Email" type="email" placeholder="you@example.com" required :error="errors.email" />
    <AppInput id="password" v-model="form.password" label="Password" type="password" placeholder="••••••••" required :error="errors.password" />

    <div class="flex justify-end">
      <router-link :to="{ name: 'forgot-password' }" class="text-xs text-zinc-500 hover:text-zinc-300 transition-colors">Forgot password?</router-link>
    </div>

    <AppButton type="submit" variant="primary" block :loading="loading">Sign in</AppButton>

    <div class="relative">
      <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-zinc-800"></div></div>
      <div class="relative flex justify-center text-xs"><span class="bg-zinc-900 px-3 text-zinc-500">or</span></div>
    </div>

    <p class="text-center text-sm text-zinc-500">
      Don't have an account?
      <router-link :to="{ name: 'register' }" class="text-zinc-300 hover:text-white font-medium transition-colors">Create account</router-link>
    </p>
  </form>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppAlert from '@/components/ui/AppAlert.vue'

const router = useRouter()
const auth = useAuthStore()

const form = reactive({ email: '', password: '' })
const errors = reactive({ email: '', password: '' })
const error = ref('')
const loading = ref(false)

async function handleLogin() {
  error.value = ''
  errors.email = ''
  errors.password = ''
  loading.value = true

  try {
    await auth.login(form)
    router.push('/')
  } catch (e) {
    if (e.response?.status === 422) {
      const errs = e.response.data.errors || {}
      errors.email = errs.email?.[0] || ''
      errors.password = errs.password?.[0] || ''
    } else {
      error.value = e.response?.data?.message || 'Login failed. Please try again.'
    }
  } finally {
    loading.value = false
  }
}
</script>
