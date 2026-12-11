<script setup lang="ts">
import { ArrowRight } from 'lucide-vue-next'

definePageMeta({ layout: 'auth', middleware: 'guest' })
useHead({ title: 'Masuk' })

const { login } = useAuth()
const route = useRoute()

const email = ref('')
const password = ref('')
const error = ref<string | null>(null)
const pending = ref(false)

async function submit() {
  error.value = null
  pending.value = true
  try {
    await login(email.value, password.value)
    await navigateTo((route.query.redirect as string) || '/')
  } catch (e) {
    error.value = validationErrors(e)?.email?.[0] ?? errorMessage(e)
  } finally {
    pending.value = false
  }
}

function fillDemo() {
  email.value = 'demo@pantau.test'
  password.value = 'password'
}
</script>

<template>
  <h1 class="text-3xl font-semibold">Selamat datang kembali</h1>
  <p class="mt-2 text-slate-500 dark:text-slate-400">Masuk untuk melihat status layananmu.</p>

  <div v-if="error" class="alert-error mt-6" role="alert">{{ error }}</div>

  <form class="mt-8 space-y-5" @submit.prevent="submit">
    <div>
      <label for="email" class="label">Email</label>
      <input id="email" v-model="email" type="email" class="input" autocomplete="email" placeholder="nama@email.com" required>
    </div>
    <div>
      <label for="password" class="label">Password</label>
      <input id="password" v-model="password" type="password" class="input" autocomplete="current-password" placeholder="Masukkan password" required>
    </div>
    <button type="submit" class="btn-primary w-full" :disabled="pending">
      {{ pending ? 'Memproses…' : 'Masuk' }}
      <ArrowRight v-if="!pending" class="size-4" />
    </button>
  </form>

  <button
    type="button"
    class="mt-4 w-full rounded-xl border border-dashed border-slate-300 px-4 py-2.5 text-sm text-slate-500 transition hover:border-brand-500 hover:text-brand-700 dark:border-white/15 dark:text-slate-400 dark:hover:text-brand-300"
    @click="fillDemo"
  >
    Isi otomatis akun demo
  </button>

  <p class="mt-8 text-center text-sm text-slate-500 dark:text-slate-400">
    Belum punya akun?
    <NuxtLink to="/register" class="font-semibold text-brand-700 hover:underline dark:text-brand-400">Daftar gratis</NuxtLink>
  </p>
</template>
