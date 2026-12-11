<script setup lang="ts">
import type { Monitor, MonitorInput, ValidationErrors } from '~/types'

definePageMeta({ middleware: 'auth' })

const route = useRoute()
const api = useApi()
const id = route.params.id as string

const { data, error: loadError } = await useAsyncData(`monitor-edit-${id}`, () => api<{ data: Monitor }>(`/monitors/${id}`))
const monitor = computed(() => data.value?.data)
useHead({ title: () => `Ubah ${monitor.value?.name ?? 'monitor'}` })

const errors = ref<ValidationErrors | null>(null)
const error = ref<string | null>(null)
const pending = ref(false)
const confirmingDelete = ref(false)

async function save(input: MonitorInput) {
  errors.value = null
  error.value = null
  pending.value = true
  try {
    await api(`/monitors/${id}`, { method: 'PUT', body: input })
    await navigateTo(`/monitors/${id}`)
  } catch (e) {
    errors.value = validationErrors(e)
    if (!errors.value) error.value = errorMessage(e)
  } finally {
    pending.value = false
  }
}

async function remove() {
  try {
    await api(`/monitors/${id}`, { method: 'DELETE' })
    await navigateTo('/')
  } catch (e) {
    error.value = errorMessage(e)
    confirmingDelete.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-2xl">
    <NuxtLink :to="`/monitors/${id}`" class="text-sm text-slate-500 hover:text-slate-800">← Kembali</NuxtLink>
    <h1 class="mt-2 text-2xl font-semibold text-slate-900">Ubah monitor</h1>

    <div v-if="loadError" class="card mt-6 p-6 text-sm text-red-700">{{ errorMessage(loadError) }}</div>
    <template v-else-if="monitor">
      <div v-if="error" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</div>
      <div class="card mt-6 p-6">
        <MonitorForm :initial="monitor" submit-label="Simpan perubahan" :errors="errors" :pending="pending" @submit="save" />
      </div>

      <div class="card mt-6 border-red-200 p-6">
        <h2 class="font-semibold text-red-700">Hapus monitor</h2>
        <p class="mt-1 text-sm text-slate-600">Semua riwayat cek dan insiden monitor ini ikut terhapus permanen.</p>
        <div class="mt-4 flex gap-3">
          <button v-if="!confirmingDelete" type="button" class="btn-secondary text-red-700" @click="confirmingDelete = true">
            Hapus monitor
          </button>
          <template v-else>
            <button type="button" class="btn-danger" @click="remove">Ya, hapus permanen</button>
            <button type="button" class="btn-secondary" @click="confirmingDelete = false">Batal</button>
          </template>
        </div>
      </div>
    </template>
  </div>
</template>
