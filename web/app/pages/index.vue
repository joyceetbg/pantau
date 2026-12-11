<script setup lang="ts">
import type { Monitor } from '~/types'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Dashboard' })

const api = useApi()
const { data, status, error, refresh } = await useAsyncData('monitors', () => api<{ data: Monitor[] }>('/monitors'))

const monitors = computed(() => data.value?.data ?? [])

const summary = computed(() => {
  const list = monitors.value
  const withTime = list.filter(m => m.avg_response_time_ms != null)
  return {
    total: list.length,
    up: list.filter(m => m.is_active && m.status === 'up').length,
    down: list.filter(m => m.is_active && m.status === 'down').length,
    avg: withTime.length
      ? Math.round(withTime.reduce((s, m) => s + m.avg_response_time_ms!, 0) / withTime.length)
      : null,
  }
})

// Perbarui data otomatis tiap 30 detik.
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => (timer = setInterval(() => refresh(), 30_000)))
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold text-slate-900">Dashboard</h1>
      <p class="text-sm text-slate-500">Diperbarui otomatis setiap 30 detik.</p>
    </div>
    <NuxtLink to="/monitors/new" class="btn-primary">+ Tambah monitor</NuxtLink>
  </div>

  <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <StatCard label="Total monitor" :value="summary.total" />
    <StatCard label="Up" :value="summary.up" tone="good" />
    <StatCard label="Down" :value="summary.down" :tone="summary.down > 0 ? 'bad' : 'default'" />
    <StatCard label="Rata-rata response (24 jam)" :value="summary.avg === null ? '–' : `${summary.avg} ms`" />
  </div>

  <div v-if="error" class="card mt-6 p-6 text-sm text-red-700" role="alert">
    {{ errorMessage(error) }}
    <button class="btn-secondary ml-3" @click="refresh()">Coba lagi</button>
  </div>

  <div v-else-if="status !== 'pending' && monitors.length === 0" class="card mt-6 px-6 py-14 text-center">
    <p class="text-lg font-medium text-slate-900">Belum ada monitor</p>
    <p class="mt-1 text-sm text-slate-500">Tambahkan website atau endpoint API pertama yang ingin kamu pantau.</p>
    <NuxtLink to="/monitors/new" class="btn-primary mt-5">+ Tambah monitor</NuxtLink>
  </div>

  <div v-else class="card mt-6 overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-slate-200 text-xs tracking-wide text-slate-500 uppercase">
        <tr>
          <th scope="col" class="px-4 py-3 font-medium">Monitor</th>
          <th scope="col" class="px-4 py-3 font-medium">Status</th>
          <th scope="col" class="px-4 py-3 text-right font-medium">Uptime 24j</th>
          <th scope="col" class="px-4 py-3 text-right font-medium">Response</th>
          <th scope="col" class="hidden px-4 py-3 font-medium md:table-cell">Cek terakhir</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <tr v-for="m in monitors" :key="m.id" class="hover:bg-slate-50">
          <td class="px-4 py-3">
            <NuxtLink :to="`/monitors/${m.id}`" class="font-medium text-slate-900 hover:text-brand-700 hover:underline">
              {{ m.name }}
            </NuxtLink>
            <p class="max-w-xs truncate font-mono text-xs text-slate-500">{{ m.url }}</p>
            <p v-if="m.open_incident" class="mt-1 text-xs text-red-600">{{ m.open_incident.cause }}</p>
          </td>
          <td class="px-4 py-3"><StatusBadge :status="m.status" :active="m.is_active" /></td>
          <td class="px-4 py-3 text-right tabular-nums">{{ formatUptime(m.uptime?.['24h']) }}</td>
          <td class="px-4 py-3 text-right tabular-nums">{{ m.avg_response_time_ms == null ? '–' : `${m.avg_response_time_ms} ms` }}</td>
          <td class="hidden px-4 py-3 text-slate-500 md:table-cell">{{ timeAgo(m.last_checked_at) }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
