<template>
  <form @submit.prevent="handleRegister" class="space-y-5">
    <AppAlert v-if="error" variant="error">{{ error }}</AppAlert>

    <AppInput id="name" v-model="form.name" label="Full Name" placeholder="Your name" required :error="errors.name" />
    <AppInput id="email" v-model="form.email" label="Email" type="email" placeholder="you@example.com" required :error="errors.email" />
    <AppInput id="password" v-model="form.password" label="Password" type="password" placeholder="••••••••" required :error="errors.password" />
    <AppInput id="password_confirmation" v-model="form.password_confirmation" label="Confirm Password" type="password" placeholder="••••••••" required />

    <AppButton type="submit" variant="primary" block :loading="loading">Create account</AppButton>

    <div class="relative">
      <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-zinc-800"></div></div>
      <div class="relative flex justify-center text-xs"><span class="bg-zinc-900 px-3 text-zinc-500">or</span></div>
    </div>

    <p class="text-center text-sm text-zinc-500">
      Already have an account?
      <router-link :to="{ name: 'login' }" class="text-zinc-300 hover:text-white font-medium transition-colors">Sign in</router-link>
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

const form = reactive({ name: '', email: '', password: '', password_confirmation: '' })
const errors = reactive({ name: '', email: '', password: '' })
const error = ref('')
const loading = ref(false)

async function handleRegister() {
  error.value = ''
  Object.keys(errors).forEach(k => errors[k] = '')
  loading.value = true

  try {
    await auth.register(form)
    router.push('/')
  } catch (e) {
    if (e.response?.status === 422) {
      const errs = e.response.data.errors || {}
      Object.keys(errors).forEach(k => errors[k] = errs[k]?.[0] || '')
    } else {
      error.value = e.response?.data?.message || 'Registration failed.'
    }
  } finally {
    loading.value = false
  }
}
</script>
