<script setup lang="ts">
import type { Incident, Monitor, MonitorCheck } from '~/types'

definePageMeta({ middleware: 'auth' })

const route = useRoute()
const api = useApi()
const id = route.params.id as string

type Period = '24h' | '7d' | '30d'
const period = ref<Period>('24h')
const periods: { value: Period; label: string }[] = [
  { value: '24h', label: '24 jam' },
  { value: '7d', label: '7 hari' },
  { value: '30d', label: '30 hari' },
]

const { data: monitorRes, error, refresh: refreshMonitor } = await useAsyncData(`monitor-${id}`, () =>
  api<{ data: Monitor }>(`/monitors/${id}`),
)
const { data: checksRes, refresh: refreshChecks } = await useAsyncData(
  `checks-${id}`,
  () => api<{ data: MonitorCheck[] }>(`/monitors/${id}/checks`, { query: { period: period.value } }),
  { watch: [period] },
)
const { data: incidentsRes, refresh: refreshIncidents } = await useAsyncData(`incidents-${id}`, () =>
  api<{ data: Incident[] }>(`/monitors/${id}/incidents`),
)

const monitor = computed(() => monitorRes.value?.data)
const checks = computed(() => checksRes.value?.data ?? [])
const incidents = computed(() => incidentsRes.value?.data ?? [])
const recentChecks = computed(() => [...checks.value].reverse().slice(0, 10))

useHead({ title: () => monitor.value?.name ?? 'Monitor' })

const checking = ref(false)
const checkMessage = ref<string | null>(null)

async function checkNow() {
  checking.value = true
  checkMessage.value = null
  try {
    const res = await api<{ data: MonitorCheck }>(`/monitors/${id}/check`, { method: 'POST' })
    checkMessage.value = res.data.is_up
      ? `✓ Up · ${res.data.status_code} · ${res.data.response_time_ms} ms`
      : `✗ Down · ${res.data.error}`
    await Promise.all([refreshMonitor(), refreshChecks(), refreshIncidents()])
  } catch (e) {
    checkMessage.value = errorMessage(e)
  } finally {
    checking.value = false
  }
}

const sslDaysLeft = computed(() => {
  const exp = monitor.value?.ssl_expires_at
  return exp ? Math.floor((new Date(exp).getTime() - Date.now()) / 86_400_000) : null
})
</script>

<template>
  <NuxtLink to="/" class="text-sm text-slate-500 hover:text-slate-800">← Dashboard</NuxtLink>

  <div v-if="error" class="card mt-4 p-6 text-sm text-red-700" role="alert">
    {{ error.statusCode === 403 || error.statusCode === 404 ? 'Monitor tidak ditemukan.' : errorMessage(error) }}
  </div>

  <template v-else-if="monitor">
    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
      <div class="min-w-0">
        <div class="flex items-center gap-3">
          <h1 class="truncate text-2xl font-semibold text-slate-900">{{ monitor.name }}</h1>
          <StatusBadge :status="monitor.status" :active="monitor.is_active" />
        </div>
        <a :href="monitor.url" target="_blank" rel="noopener" class="font-mono text-sm break-all text-slate-500 hover:underline">
          {{ monitor.method }} {{ monitor.url }}
        </a>
        <p class="mt-1 text-xs text-slate-500">
          Dicek setiap {{ monitor.interval_minutes }} menit · terakhir {{ timeAgo(monitor.last_checked_at) }}
        </p>
      </div>
      <div class="flex gap-2">
        <button type="button" class="btn-secondary" :disabled="checking" @click="checkNow">
          {{ checking ? 'Mengecek…' : 'Cek sekarang' }}
        </button>
        <NuxtLink :to="`/monitors/${id}/edit`" class="btn-secondary">Ubah</NuxtLink>
      </div>
    </div>

    <p v-if="checkMessage" class="mt-3 text-sm text-slate-700" role="status">{{ checkMessage }}</p>

    <div
      v-if="monitor.open_incident"
      class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
      role="alert"
    >
      <p class="font-semibold">Sedang down sejak {{ formatDateTime(monitor.open_incident.started_at) }}</p>
      <p>Penyebab: {{ monitor.open_incident.cause }} · sudah {{ formatDuration(monitor.open_incident.duration_seconds) }}</p>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
      <StatCard label="Uptime 24 jam" :value="formatUptime(monitor.uptime?.['24h'])" />
      <StatCard label="Uptime 7 hari" :value="formatUptime(monitor.uptime?.['7d'])" />
      <StatCard label="Uptime 30 hari" :value="formatUptime(monitor.uptime?.['30d'])" />
      <StatCard
        label="Sertifikat SSL"
        :value="sslDaysLeft === null ? '–' : `${sslDaysLeft} hari lagi`"
        :tone="sslDaysLeft !== null && sslDaysLeft < 14 ? 'bad' : 'default'"
      />
    </div>

    <section class="card mt-6 p-5" aria-labelledby="chart-title">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 id="chart-title" class="font-semibold text-slate-900">Response time</h2>
        <div class="inline-flex rounded-lg border border-slate-200 p-0.5" role="group" aria-label="Rentang waktu">
          <button
            v-for="p in periods"
            :key="p.value"
            type="button"
            class="rounded-md px-3 py-1 text-sm"
            :class="period === p.value ? 'bg-brand-700 text-white' : 'text-slate-600 hover:bg-slate-100'"
            :aria-pressed="period === p.value"
            @click="period = p.value"
          >
            {{ p.label }}
          </button>
        </div>
      </div>
      <ResponseChart :checks="checks" />
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <section class="card" aria-labelledby="incidents-title">
        <h2 id="incidents-title" class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">Riwayat insiden</h2>
        <p v-if="incidents.length === 0" class="px-5 py-8 text-center text-sm text-slate-500">Belum pernah down. 🎉</p>
        <ul v-else class="divide-y divide-slate-100">
          <li v-for="i in incidents" :key="i.id" class="px-5 py-3 text-sm">
            <div class="flex justify-between gap-3">
              <span class="font-medium" :class="i.is_ongoing ? 'text-red-700' : 'text-slate-800'">
                {{ i.is_ongoing ? 'Berlangsung' : 'Selesai' }} · {{ formatDuration(i.duration_seconds) }}
              </span>
              <span class="shrink-0 text-slate-500">{{ formatDateTime(i.started_at) }}</span>
            </div>
            <p class="text-slate-500">{{ i.cause }}</p>
          </li>
        </ul>
      </section>

      <section class="card" aria-labelledby="checks-title">
        <h2 id="checks-title" class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">Cek terakhir</h2>
        <p v-if="recentChecks.length === 0" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada data.</p>
        <ul v-else class="divide-y divide-slate-100">
          <li v-for="c in recentChecks" :key="c.id" class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
            <span class="flex min-w-0 items-center gap-2">
              <span class="size-2 shrink-0 rounded-full" :class="c.is_up ? 'bg-emerald-500' : 'bg-red-500'" aria-hidden="true" />
              <span class="sr-only">{{ c.is_up ? 'Up' : 'Down' }}</span>
              <span class="truncate text-slate-700">{{ c.is_up ? c.status_code : c.error }}</span>
            </span>
            <span class="shrink-0 text-slate-500 tabular-nums">
              {{ c.response_time_ms != null ? `${c.response_time_ms} ms · ` : '' }}{{ timeAgo(c.checked_at) }}
            </span>
          </li>
        </ul>
      </section>
    </div>
  </template>
</template>
