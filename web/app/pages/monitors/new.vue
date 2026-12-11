<script setup lang="ts">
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
    <NuxtLink to="/" class="text-sm text-slate-500 hover:text-slate-800">← Dashboard</NuxtLink>
    <h1 class="mt-2 text-2xl font-semibold text-slate-900">Tambah monitor</h1>
    <div v-if="error" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</div>
    <div class="card mt-6 p-6">
      <MonitorForm submit-label="Simpan & cek sekarang" :errors="errors" :pending="pending" @submit="save" />
    </div>
  </div>
</template>
