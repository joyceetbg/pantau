<script setup lang="ts">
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
</script>

<template>
  <h1 class="text-xl font-semibold text-slate-900">Masuk</h1>
  <p class="mt-1 text-sm text-slate-500">Pantau uptime website dan API kamu.</p>

  <div v-if="error" class="mt-5 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</div>

  <form class="mt-6 space-y-4" @submit.prevent="submit">
    <div>
      <label for="email" class="label">Email</label>
      <input id="email" v-model="email" type="email" class="input" autocomplete="email" required>
    </div>
    <div>
      <label for="password" class="label">Password</label>
      <input id="password" v-model="password" type="password" class="input" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn-primary w-full" :disabled="pending">{{ pending ? 'Memproses…' : 'Masuk' }}</button>
  </form>

  <p class="mt-6 text-center text-sm text-slate-500">
    Belum punya akun? <NuxtLink to="/register" class="font-medium text-brand-700 hover:underline">Daftar</NuxtLink>
  </p>
</template>
