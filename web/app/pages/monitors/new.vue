<script setup lang="ts">
import { ArrowLeft } from 'lucide-vue-next'
import type { Monitor, MonitorInput, ValidationErrors } from '~/types'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Tambah monitor' })

const api = useApi()
const errors = ref<ValidationErrors | null>(null)
const error = ref<string | null>(null)
const pending = ref(false)

async function save(input: MonitorInput) {
  errors.value = null
  error.value = null
  pending.value = true
  try {
    const res = await api<{ data: Monitor }>('/monitors', { method: 'POST', body: input })
    // Langsung cek sekali agar pengguna tidak perlu menunggu jadwal pertama.
    await api(`/monitors/${res.data.id}/check`, { method: 'POST' }).catch(() => {})
    await navigateTo(`/monitors/${res.data.id}`)
  } catch (e) {
    errors.value = validationErrors(e)
    if (!errors.value) error.value = errorMessage(e)
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-2xl">
    <NuxtLink to="/" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900 dark:hover:text-white">
      <ArrowLeft class="size-4" /> Dashboard
    </NuxtLink>
    <h1 class="mt-4 text-3xl font-semibold">Tambah monitor</h1>
    <p class="mt-1 text-slate-500 dark:text-slate-400">Masukkan alamat website atau endpoint API yang ingin dipantau.</p>
    <div v-if="error" class="alert-error mt-6" role="alert">{{ error }}</div>
    <div class="card mt-8 p-6 sm:p-8">
      <MonitorForm submit-label="Simpan & cek sekarang" :errors="errors" :pending="pending" @submit="save" />
    </div>
  </div>
</template>
