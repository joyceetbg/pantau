<script setup lang="ts">
import type { MonitorStatus } from '~/types'

definePageMeta({ layout: 'public' })

interface StatusPage {
  owner: string
  overall: 'operational' | 'degraded' | 'unknown'
  monitors: {
    id: number
    name: string
    status: MonitorStatus
    uptime_30d: number | null
    recent_incidents: { started_at: string; resolved_at: string | null; duration_seconds: number }[]
  }[]
}

const route = useRoute()
const config = useRuntimeConfig()
const username = route.params.username as string

// Halaman publik: tanpa token, dirender di server (SSR) agar cepat & ramah SEO.
const { data, error } = await useFetch<StatusPage>(`/status/${username}`, {
  baseURL: config.public.apiBase,
  headers: { Accept: 'application/json' },
})

useHead({ title: () => (data.value ? `Status ${data.value.owner}` : 'Halaman status') })

const banner = computed(() => ({
  operational: { text: 'Semua sistem berjalan normal', cls: 'bg-emerald-600' },
  degraded: { text: 'Sebagian sistem mengalami gangguan', cls: 'bg-red-600' },
  unknown: { text: 'Belum ada layanan yang ditampilkan', cls: 'bg-slate-500' },
}[data.value?.overall ?? 'unknown']))

const incidents = computed(() =>
  (data.value?.monitors ?? [])
    .flatMap(m => m.recent_incidents.map(i => ({ ...i, name: m.name })))
    .sort((a, b) => b.started_at.localeCompare(a.started_at))
    .slice(0, 10),
)
</script>

<template>
  <div v-if="error" class="card p-10 text-center">
    <p class="text-lg font-medium text-slate-900">Halaman status tidak ditemukan</p>
    <p class="mt-1 text-sm text-slate-500">Periksa kembali alamatnya.</p>
  </div>

  <template v-else-if="data">
    <h1 class="text-2xl font-semibold text-slate-900">Status layanan {{ data.owner }}</h1>

    <div class="mt-6 rounded-xl px-5 py-4 font-medium text-white shadow-sm" :class="banner.cls" role="status">
      {{ banner.text }}
    </div>

    <ul v-if="data.monitors.length" class="card mt-6 divide-y divide-slate-100">
      <li v-for="m in data.monitors" :key="m.id" class="flex items-center justify-between gap-4 px-5 py-4">
        <span class="font-medium text-slate-800">{{ m.name }}</span>
        <span class="flex items-center gap-4">
          <span class="text-sm text-slate-500 tabular-nums">{{ formatUptime(m.uptime_30d) }} <span class="hidden sm:inline">uptime 30 hari</span></span>
          <StatusBadge :status="m.status" />
        </span>
      </li>
    </ul>

    <section class="mt-10" aria-labelledby="past-incidents">
      <h2 id="past-incidents" class="text-lg font-semibold text-slate-900">Insiden 30 hari terakhir</h2>
      <p v-if="incidents.length === 0" class="mt-3 text-sm text-slate-500">Tidak ada insiden.</p>
      <ul v-else class="mt-3 space-y-3">
        <li v-for="(i, idx) in incidents" :key="idx" class="card px-5 py-3 text-sm">
          <p class="font-medium text-slate-800">{{ i.name }}</p>
          <p class="text-slate-500">
            {{ formatDateTime(i.started_at) }} ·
            <span :class="i.resolved_at ? '' : 'font-medium text-red-600'">
              {{ i.resolved_at ? `pulih setelah ${formatDuration(i.duration_seconds)}` : 'masih berlangsung' }}
            </span>
          </p>
        </li>
      </ul>
    </section>
  </template>
</template>
