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
  { key: 'name', label: 'Nama', type: 'text', autocomplete: 'name', placeholder: 'Nama lengkap' },
  { key: 'username', label: 'Username', type: 'text', autocomplete: 'username', placeholder: 'namakamu', hint: 'Dipakai untuk alamat halaman status publik.' },
  { key: 'email', label: 'Email', type: 'email', autocomplete: 'email', placeholder: 'nama@email.com' },
  { key: 'password', label: 'Password', type: 'password', autocomplete: 'new-password', placeholder: 'Minimal 8 karakter' },
  { key: 'password_confirmation', label: 'Ulangi password', type: 'password', autocomplete: 'new-password', placeholder: 'Ketik ulang password' },
] as const
</script>

<template>
  <h1 class="text-3xl font-semibold">Buat akun</h1>
  <p class="mt-2 text-slate-500 dark:text-slate-400">Mulai pantau website pertamamu dalam semenit.</p>

  <div v-if="error" class="alert-error mt-6" role="alert">{{ error }}</div>

  <form class="mt-8 space-y-4" novalidate @submit.prevent="submit">
    <div v-for="f in fields" :key="f.key">
      <label :for="f.key" class="label">{{ f.label }}</label>
      <input
        :id="f.key"
        v-model="form[f.key]"
        :type="f.type"
        :autocomplete="f.autocomplete"
        :placeholder="f.placeholder"
        class="input"
        :aria-invalid="!!errors?.[f.key]"
        required
      >
      <p v-if="errors?.[f.key]" class="field-error">{{ errors[f.key]![0] }}</p>
      <p v-else-if="'hint' in f" class="mt-1.5 text-xs text-slate-500">{{ f.hint }}</p>
    </div>
    <button type="submit" class="btn-primary mt-2 w-full" :disabled="pending">{{ pending ? 'Memproses…' : 'Buat akun' }}</button>
  </form>

  <p class="mt-8 text-center text-sm text-slate-500 dark:text-slate-400">
    Sudah punya akun?
    <NuxtLink to="/login" class="font-semibold text-brand-700 hover:underline dark:text-brand-400">Masuk</NuxtLink>
  </p>
</template>
