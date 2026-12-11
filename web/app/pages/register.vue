<script setup lang="ts">
import type { ValidationErrors } from '~/types'

definePageMeta({ layout: 'auth', middleware: 'guest' })
useHead({ title: 'Daftar' })

const { register } = useAuth()

const form = reactive({ name: '', username: '', email: '', password: '', password_confirmation: '' })
const errors = ref<ValidationErrors | null>(null)
const error = ref<string | null>(null)
const pending = ref(false)

async function submit() {
  errors.value = null
  error.value = null
  pending.value = true
  try {
    await register({ ...form })
    await navigateTo('/')
  } catch (e) {
    errors.value = validationErrors(e)
    if (!errors.value) error.value = errorMessage(e)
  } finally {
    pending.value = false
  }
}

const fields = [
  { key: 'name', label: 'Nama', type: 'text', autocomplete: 'name' },
  { key: 'username', label: 'Username', type: 'text', autocomplete: 'username', hint: 'Dipakai untuk alamat halaman status publik.' },
  { key: 'email', label: 'Email', type: 'email', autocomplete: 'email' },
  { key: 'password', label: 'Password', type: 'password', autocomplete: 'new-password', hint: 'Minimal 8 karakter.' },
  { key: 'password_confirmation', label: 'Ulangi password', type: 'password', autocomplete: 'new-password' },
] as const
</script>

<template>
  <h1 class="text-xl font-semibold text-slate-900">Buat akun</h1>

  <div v-if="error" class="mt-5 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</div>

  <form class="mt-6 space-y-4" novalidate @submit.prevent="submit">
    <div v-for="f in fields" :key="f.key">
      <label :for="f.key" class="label">{{ f.label }}</label>
      <input
        :id="f.key"
        v-model="form[f.key]"
        :type="f.type"
        :autocomplete="f.autocomplete"
        class="input"
        :aria-invalid="!!errors?.[f.key]"
        required
      >
      <p v-if="errors?.[f.key]" class="field-error">{{ errors[f.key]![0] }}</p>
      <p v-else-if="'hint' in f" class="mt-1 text-xs text-slate-500">{{ f.hint }}</p>
    </div>
    <button type="submit" class="btn-primary w-full" :disabled="pending">{{ pending ? 'Memproses…' : 'Daftar' }}</button>
  </form>

  <p class="mt-6 text-center text-sm text-slate-500">
    Sudah punya akun? <NuxtLink to="/login" class="font-medium text-brand-700 hover:underline">Masuk</NuxtLink>
  </p>
</template>
