<script setup lang="ts">
import { Activity, ArrowDownCircle, CheckCircle2, Gauge, Plus, Search } from 'lucide-vue-next'
import type { Monitor } from '~/types'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Dashboard' })

const api = useApi()
const { user } = useAuth()
const { data, status, error, refresh } = await useAsyncData('monitors', () => api<{ data: Monitor[] }>('/monitors'))

const monitors = computed(() => data.value?.data ?? [])

type Filter = 'all' | 'up' | 'down' | 'paused'
const filter = ref<Filter>('all')
const search = ref('')

const matches = (m: Monitor, f: Filter) =>
  f === 'all' ? true
    : f === 'paused' ? !m.is_active
      : m.is_active && m.status === f

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  return monitors.value
    .filter(m => matches(m, filter.value))
    .filter(m => !q || m.name.toLowerCase().includes(q) || m.url.toLowerCase().includes(q))
    // Yang down tampil paling atas.
    .sort((a, b) => Number(b.is_active && b.status === 'down') - Number(a.is_active && a.status === 'down'))
})

const filters = computed(() => ([
  { value: 'all', label: 'Semua' },
  { value: 'up', label: 'Up' },
  { value: 'down', label: 'Down' },
  { value: 'paused', label: 'Dijeda' },
] as const).map(f => ({ ...f, count: monitors.value.filter(m => matches(m, f.value)).length })))

const summary = computed(() => {
  const list = monitors.value
  const withTime = list.filter(m => m.avg_response_time_ms != null)
  const withUptime = list.filter(m => m.is_active && m.uptime?.['24h'] != null)
  return {
    total: list.length,
    up: list.filter(m => m.is_active && m.status === 'up').length,
    down: list.filter(m => m.is_active && m.status === 'down').length,
    avg: withTime.length ? Math.round(withTime.reduce((s, m) => s + m.avg_response_time_ms!, 0) / withTime.length) : null,
    uptime: withUptime.length ? withUptime.reduce((s, m) => s + m.uptime!['24h']!, 0) / withUptime.length : null,
  }
})

// Dihitung sekali (di server saat SSR) lalu dibawa ke browser, agar tidak terjadi hydration mismatch.
// Zona waktu Asia/Jakarta dipakai eksplisit karena server production biasanya UTC.
const greeting = useState('greeting', () => {
  const h = Number(new Intl.DateTimeFormat('en', { hour: 'numeric', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(new Date()))
  return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam'
})

// Perbarui data otomatis tiap 30 detik.
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => (timer = setInterval(() => refresh(), 30_000)))
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="text-sm font-medium text-brand-700 dark:text-brand-400">{{ greeting }}, {{ user?.name?.split(' ')[0] }} 👋</p>
      <h1 class="mt-1 text-3xl font-semibold">Ringkasan layanan</h1>
    </div>
    <NuxtLink to="/monitors/new" class="btn-primary"><Plus class="size-4" /> Tambah monitor</NuxtLink>
  </div>

  <!-- Banner kondisi umum -->
  <div
    v-if="monitors.length"
    class="mt-6 flex items-center gap-3 rounded-2xl border px-5 py-4 text-sm font-medium"
    :class="summary.down
      ? 'border-red-200 bg-red-50 text-red-800 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300'
      : 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300'"
    role="status"
  >
    <ArrowDownCircle v-if="summary.down" class="size-5 shrink-0" />
    <CheckCircle2 v-else class="size-5 shrink-0" />
    {{ summary.down ? `${summary.down} layanan sedang down dan perlu dicek.` : 'Semua layanan aktif berjalan normal.' }}
  </div>

  <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <StatCard label="Total monitor" :value="summary.total" :icon="Activity" tone="brand" :hint="`${summary.up} up · ${summary.down} down`" />
    <StatCard label="Uptime rata-rata" :value="formatUptime(summary.uptime === null ? null : Math.round(summary.uptime * 100) / 100)" :icon="CheckCircle2" tone="good" hint="24 jam terakhir" />
    <StatCard label="Sedang down" :value="summary.down" :icon="ArrowDownCircle" :tone="summary.down ? 'bad' : 'default'" hint="Butuh perhatian" />
    <StatCard label="Response rata-rata" :value="summary.avg === null ? '–' : `${summary.avg} ms`" :icon="Gauge" hint="24 jam terakhir" />
  </div>

  <!-- Toolbar -->
  <div class="mt-10 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-white/5" role="tablist" aria-label="Filter status">
      <button
        v-for="f in filters"
        :key="f.value"
        type="button"
        role="tab"
        :aria-selected="filter === f.value"
        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition"
        :class="filter === f.value
          ? 'bg-white text-slate-900 shadow-sm dark:bg-ink-700 dark:text-white'
          : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'"
        @click="filter = f.value"
      >
        {{ f.label }}
        <span class="rounded-md bg-slate-900/5 px-1.5 text-xs tabular-nums dark:bg-white/10">{{ f.count }}</span>
      </button>
    </div>
    <div class="relative sm:w-72">
      <Search class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
      <input v-model="search" type="search" class="input pl-10" placeholder="Cari nama atau URL…" aria-label="Cari monitor">
    </div>
  </div>

  <!-- Error -->
  <div v-if="error" class="alert-error mt-6 flex items-center justify-between gap-4" role="alert">
    {{ errorMessage(error) }}
    <button class="btn-secondary" @click="refresh()">Coba lagi</button>
  </div>

  <!-- Loading -->
  <div v-else-if="status === 'pending' && !data" class="mt-6 grid gap-4 md:grid-cols-2">
    <div v-for="i in 4" :key="i" class="card space-y-4 p-5">
      <div class="skeleton h-5 w-1/2" />
      <div class="skeleton h-4 w-3/4" />
      <div class="skeleton h-6 w-full" />
    </div>
  </div>

  <!-- Kosong -->
  <div v-else-if="monitors.length === 0" class="card mt-6 px-6 py-16 text-center">
    <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300">
      <Activity class="size-7" />
    </div>
    <h2 class="mt-5 text-lg font-semibold">Belum ada monitor</h2>
    <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">
      Tambahkan website atau endpoint API pertama yang ingin kamu pantau. Pengecekan dimulai otomatis.
    </p>
    <NuxtLink to="/monitors/new" class="btn-primary mt-6"><Plus class="size-4" /> Tambah monitor</NuxtLink>
  </div>

  <p v-else-if="filtered.length === 0" class="mt-10 text-center text-sm text-slate-500">Tidak ada monitor yang cocok.</p>

  <!-- Daftar monitor -->
  <TransitionGroup v-else tag="div" class="mt-6 grid gap-4 md:grid-cols-2" move-class="transition duration-300">
    <NuxtLink
      v-for="(m, i) in filtered"
      :key="m.id"
      :to="`/monitors/${m.id}`"
      class="card card-hover group block animate-fade-up p-5"
      :class="m.is_active && m.status === 'down' ? '!border-red-300 dark:!border-red-500/40' : ''"
      :style="{ animationDelay: `${i * 40}ms` }"
    >
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <h3 class="truncate font-semibold group-hover:text-brand-700 dark:group-hover:text-brand-300">{{ m.name }}</h3>
          <p class="truncate font-mono text-xs text-slate-500">{{ m.url }}</p>
        </div>
        <StatusBadge :status="m.status" :active="m.is_active" />
      </div>

      <p v-if="m.open_incident" class="mt-3 rounded-lg bg-red-50 px-3 py-1.5 text-xs text-red-700 dark:bg-red-500/10 dark:text-red-300">
        {{ m.open_incident.cause }} · {{ formatDuration(m.open_incident.duration_seconds) }}
      </p>

      <HeartbeatBar class="mt-4" :beats="m.heartbeat ?? []" />

      <div class="mt-4 flex items-end justify-between gap-4">
        <dl class="flex gap-6 text-sm">
          <div>
            <dt class="text-xs text-slate-500">Uptime 24j</dt>
            <dd class="font-semibold text-slate-900 tabular-nums dark:text-white">{{ formatUptime(m.uptime?.['24h']) }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Response</dt>
            <dd class="font-semibold text-slate-900 tabular-nums dark:text-white">{{ m.avg_response_time_ms == null ? '–' : `${m.avg_response_time_ms} ms` }}</dd>
          </div>
          <div class="hidden sm:block">
            <dt class="text-xs text-slate-500">Cek terakhir</dt>
            <dd class="font-medium text-slate-700 dark:text-slate-300">{{ timeAgo(m.last_checked_at) }}</dd>
          </div>
        </dl>
        <div class="w-24 shrink-0">
          <Sparkline :values="(m.heartbeat ?? []).map(b => b.response_time_ms)" />
        </div>
      </div>
    </NuxtLink>
  </TransitionGroup>
</template>
