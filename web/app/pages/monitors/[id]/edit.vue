<script setup lang="ts">
import { ArrowLeft, Trash2 } from 'lucide-vue-next'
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
    <NuxtLink :to="`/monitors/${id}`" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900 dark:hover:text-white">
      <ArrowLeft class="size-4" /> Kembali
    </NuxtLink>
    <h1 class="mt-4 text-3xl font-semibold">Ubah monitor</h1>

    <div v-if="loadError" class="alert-error mt-6">{{ errorMessage(loadError) }}</div>
    <template v-else-if="monitor">
      <p class="mt-1 text-slate-500 dark:text-slate-400">{{ monitor.name }}</p>
      <div v-if="error" class="alert-error mt-6" role="alert">{{ error }}</div>
      <div class="card mt-8 p-6 sm:p-8">
        <MonitorForm :initial="monitor" submit-label="Simpan perubahan" :errors="errors" :pending="pending" :cancel-to="`/monitors/${id}`" @submit="save" />
      </div>

      <div class="mt-8 rounded-2xl border border-red-200 p-6 dark:border-red-500/20">
        <h2 class="font-semibold !text-red-700 dark:!text-red-400">Zona berbahaya</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Menghapus monitor juga menghapus semua riwayat cek dan insidennya secara permanen.</p>
        <div class="mt-4 flex flex-wrap gap-3">
          <button v-if="!confirmingDelete" type="button" class="btn-secondary !text-red-600 dark:!text-red-400" @click="confirmingDelete = true">
            <Trash2 class="size-4" /> Hapus monitor
          </button>
          <template v-else>
            <button type="button" class="btn-danger" @click="remove"><Trash2 class="size-4" /> Ya, hapus permanen</button>
            <button type="button" class="btn-secondary" @click="confirmingDelete = false">Batal</button>
          </template>
        </div>
      </div>
    </template>
  </div>
</template>
