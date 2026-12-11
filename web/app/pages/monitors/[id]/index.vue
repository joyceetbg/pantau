<script setup lang="ts">
import { AlertTriangle, ArrowLeft, Clock, Pencil, RefreshCw, ShieldCheck, TrendingUp } from 'lucide-vue-next'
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
const { data: checksRes, status: checksStatus, refresh: refreshChecks } = await useAsyncData(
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
const recentChecks = computed(() => [...checks.value].reverse().slice(0, 8))

const stats = computed(() => {
  const ms = checks.value.map(c => c.response_time_ms).filter((v): v is number => v !== null).sort((a, b) => a - b)
  if (!ms.length) return null
  return {
    avg: Math.round(ms.reduce((s, v) => s + v, 0) / ms.length),
    min: ms[0],
    max: ms.at(-1),
    p95: ms[Math.min(ms.length - 1, Math.floor(ms.length * 0.95))],
  }
})

useHead({ title: () => monitor.value?.name ?? 'Monitor' })

const checking = ref(false)
const checkResult = ref<{ ok: boolean; text: string } | null>(null)

async function checkNow() {
  checking.value = true
  checkResult.value = null
  try {
    const res = await api<{ data: MonitorCheck }>(`/monitors/${id}/check`, { method: 'POST' })
    checkResult.value = res.data.is_up
      ? { ok: true, text: `Up · HTTP ${res.data.status_code} · ${res.data.response_time_ms} ms` }
      : { ok: false, text: `Down · ${res.data.error}` }
    await Promise.all([refreshMonitor(), refreshChecks(), refreshIncidents()])
  } catch (e) {
    checkResult.value = { ok: false, text: errorMessage(e) }
  } finally {
    checking.value = false
  }
}

const ssl = computed((): { value: string; tone: 'good' | 'bad' | 'default'; hint: string } => {
  const m = monitor.value
  if (!m) return { value: '–', tone: 'default', hint: '' }
  if (!m.url.toLowerCase().startsWith('https://')) return { value: '–', tone: 'default', hint: 'Tidak memakai HTTPS' }
  if (m.ssl_error) return { value: 'Error', tone: 'bad', hint: m.ssl_error }
  if (!m.ssl_expires_at) return { value: '–', tone: 'default', hint: 'Belum dicek' }
  const days = Math.floor((new Date(m.ssl_expires_at).getTime() - Date.now()) / 86_400_000)
  if (days < 0) return { value: 'Kedaluwarsa', tone: 'bad', hint: `Sejak ${formatDateTime(m.ssl_expires_at)}` }
  return {
    value: `${days} hari`,
    tone: days < 14 ? 'bad' : 'good',
    hint: days < 14 ? 'Segera perpanjang!' : `Berlaku s.d. ${formatDateTime(m.ssl_expires_at)}`,
  }
})
</script>

<template>
  <NuxtLink to="/" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900 dark:hover:text-white">
    <ArrowLeft class="size-4" /> Dashboard
  </NuxtLink>

  <div v-if="error" class="card mt-6 px-6 py-14 text-center" role="alert">
    <h1 class="text-lg font-semibold">
      {{ error.statusCode === 403 || error.statusCode === 404 ? 'Monitor tidak ditemukan' : 'Gagal memuat monitor' }}
    </h1>
    <p class="mt-1 text-sm text-slate-500">{{ errorMessage(error) }}</p>
  </div>

  <template v-else-if="monitor">
    <!-- Kepala -->
    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="truncate text-3xl font-semibold">{{ monitor.name }}</h1>
          <StatusBadge :status="monitor.status" :active="monitor.is_active" />
        </div>
        <a :href="monitor.url" target="_blank" rel="noopener" class="mt-1.5 inline-flex items-center gap-2 font-mono text-sm break-all text-slate-500 hover:text-brand-700 dark:hover:text-brand-300">
          <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ monitor.method }}</span>
          {{ monitor.url }}
        </a>
        <p class="mt-2 flex items-center gap-1.5 text-xs text-slate-500">
          <Clock class="size-3.5" /> Dicek setiap {{ monitor.interval_minutes }} menit · terakhir {{ timeAgo(monitor.last_checked_at) }}
        </p>
      </div>
      <div class="flex gap-2">
        <button type="button" class="btn-secondary" :disabled="checking" @click="checkNow">
          <RefreshCw class="size-4" :class="{ 'animate-spin': checking }" />
          {{ checking ? 'Mengecek…' : 'Cek sekarang' }}
        </button>
        <NuxtLink :to="`/monitors/${id}/edit`" class="btn-secondary"><Pencil class="size-4" /> Ubah</NuxtLink>
      </div>
    </div>

    <Transition enter-from-class="opacity-0 -translate-y-1" enter-active-class="transition">
      <p
        v-if="checkResult"
        class="mt-4 inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium"
        :class="checkResult.ok ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300'"
        role="status"
      >
        <span class="size-2 rounded-full" :class="checkResult.ok ? 'bg-emerald-500' : 'bg-red-500'" />
        {{ checkResult.text }}
      </p>
    </Transition>

    <!-- Insiden berlangsung -->
    <div
      v-if="monitor.open_incident"
      class="mt-6 flex gap-4 rounded-2xl border border-red-200 bg-gradient-to-r from-red-50 to-white p-5 dark:border-red-500/20 dark:from-red-500/10 dark:to-transparent"
      role="alert"
    >
      <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-400">
        <AlertTriangle class="size-5" />
      </span>
      <div class="text-sm">
        <p class="font-semibold text-red-800 dark:text-red-300">Sedang down selama {{ formatDuration(monitor.open_incident.duration_seconds) }}</p>
        <p class="mt-0.5 text-red-700/80 dark:text-red-300/70">
          Sejak {{ formatDateTime(monitor.open_incident.started_at) }} · {{ monitor.open_incident.cause }}
        </p>
      </div>
    </div>

    <!-- Heartbeat -->
    <div class="card mt-6 p-5">
      <div class="mb-3 flex items-center justify-between text-sm">
        <span class="font-medium text-slate-900 dark:text-white">40 cek terakhir</span>
        <span class="text-xs text-slate-500">lama → baru</span>
      </div>
      <HeartbeatBar :beats="monitor.heartbeat ?? []" tall />
    </div>

    <!-- Statistik -->
    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
      <StatCard label="Uptime 24 jam" :value="formatUptime(monitor.uptime?.['24h'])" :icon="TrendingUp" tone="good" />
      <StatCard label="Uptime 7 hari" :value="formatUptime(monitor.uptime?.['7d'])" :icon="TrendingUp" tone="brand" />
      <StatCard label="Uptime 30 hari" :value="formatUptime(monitor.uptime?.['30d'])" :icon="TrendingUp" tone="brand" />
      <StatCard
        label="Sertifikat SSL"
        :value="ssl.value"
        :icon="ShieldCheck"
        :tone="ssl.tone"
        :hint="ssl.hint"
      />
    </div>

    <!-- Grafik -->
    <section class="card mt-6 p-5 sm:p-6" aria-labelledby="chart-title">
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h2 id="chart-title" class="font-semibold">Response time</h2>
          <dl v-if="stats" class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm">
            <div v-for="(v, k) in { 'Rata-rata': stats.avg, 'Min': stats.min, 'Maks': stats.max, 'P95': stats.p95 }" :key="k" class="flex gap-1.5">
              <dt class="text-slate-500">{{ k }}</dt>
              <dd class="font-semibold text-slate-900 tabular-nums dark:text-white">{{ v }} ms</dd>
            </div>
          </dl>
        </div>
        <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-white/5" role="group" aria-label="Rentang waktu">
          <button
            v-for="p in periods"
            :key="p.value"
            type="button"
            class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
            :class="period === p.value
              ? 'bg-white text-slate-900 shadow-sm dark:bg-ink-700 dark:text-white'
              : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'"
            :aria-pressed="period === p.value"
            @click="period = p.value"
          >
            {{ p.label }}
          </button>
        </div>
      </div>
      <div class="mt-6 transition-opacity" :class="{ 'opacity-50': checksStatus === 'pending' }">
        <ResponseChart :checks="checks" />
      </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <!-- Insiden: timeline -->
      <section class="card p-5 sm:p-6" aria-labelledby="incidents-title">
        <h2 id="incidents-title" class="font-semibold">Riwayat insiden</h2>
        <div v-if="incidents.length === 0" class="py-10 text-center">
          <p class="text-2xl">🎉</p>
          <p class="mt-2 text-sm text-slate-500">Belum pernah down.</p>
        </div>
        <ol v-else class="mt-5 space-y-5 border-l border-slate-200 pl-6 dark:border-white/10">
          <li v-for="i in incidents" :key="i.id" class="relative text-sm">
            <span
              class="absolute top-1 -left-[31px] size-3 rounded-full ring-4 ring-white dark:ring-ink-900"
              :class="i.is_ongoing ? 'bg-red-500' : 'bg-emerald-500'"
            />
            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
              <span class="font-semibold" :class="i.is_ongoing ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white'">
                {{ i.is_ongoing ? 'Masih berlangsung' : `Pulih setelah ${formatDuration(i.duration_seconds)}` }}
              </span>
              <time class="text-xs text-slate-500" :datetime="i.started_at">{{ formatDateTime(i.started_at) }}</time>
            </div>
            <p class="mt-0.5 text-slate-500">{{ i.cause }}</p>
          </li>
        </ol>
      </section>

      <!-- Cek terakhir -->
      <section class="card p-5 sm:p-6" aria-labelledby="checks-title">
        <h2 id="checks-title" class="font-semibold">Cek terakhir</h2>
        <p v-if="recentChecks.length === 0" class="py-10 text-center text-sm text-slate-500">Belum ada data.</p>
        <ul v-else class="mt-4 divide-y divide-slate-100 dark:divide-white/5">
          <li v-for="c in recentChecks" :key="c.id" class="flex items-center justify-between gap-3 py-2.5 text-sm">
            <span class="flex min-w-0 items-center gap-3">
              <span
                class="rounded-md px-1.5 py-0.5 font-mono text-xs font-semibold"
                :class="c.is_up ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400'"
              >{{ c.status_code ?? 'ERR' }}</span>
              <span class="truncate text-slate-600 dark:text-slate-400">{{ c.is_up ? 'OK' : c.error }}</span>
            </span>
            <span class="shrink-0 text-slate-500 tabular-nums">
              <span v-if="c.response_time_ms != null" class="font-medium text-slate-700 dark:text-slate-300">{{ c.response_time_ms }} ms · </span>{{ timeAgo(c.checked_at) }}
            </span>
          </li>
        </ul>
      </section>
    </div>
  </template>
</template>
