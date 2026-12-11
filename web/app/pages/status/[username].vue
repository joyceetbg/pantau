<script setup lang="ts">
import { AlertTriangle, CheckCircle2, HelpCircle } from 'lucide-vue-next'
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
    daily: { date: string; uptime: number | null }[]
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
  operational: { text: 'Semua sistem berjalan normal', icon: CheckCircle2, cls: 'from-emerald-500 to-teal-600 shadow-emerald-500/30' },
  degraded: { text: 'Sebagian sistem mengalami gangguan', icon: AlertTriangle, cls: 'from-red-500 to-rose-600 shadow-red-500/30' },
  unknown: { text: 'Belum ada layanan yang ditampilkan', icon: HelpCircle, cls: 'from-slate-500 to-slate-600 shadow-slate-500/20' },
}[data.value?.overall ?? 'unknown']))

const incidents = computed(() =>
  (data.value?.monitors ?? [])
    .flatMap(m => m.recent_incidents.map(i => ({ ...i, name: m.name })))
    .sort((a, b) => b.started_at.localeCompare(a.started_at))
    .slice(0, 10),
)

// useState: nilai dari server dipakai ulang di browser (mencegah hydration mismatch).
const updatedAt = useState(`status-updated-${username}`, () => new Date().toISOString())
</script>

<template>
  <div v-if="error" class="card px-6 py-16 text-center">
    <h1 class="text-xl font-semibold">Halaman status tidak ditemukan</h1>
    <p class="mt-1 text-sm text-slate-500">Periksa kembali alamatnya.</p>
  </div>

  <template v-else-if="data">
    <div class="text-center">
      <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-slate-800 to-slate-950 text-xl font-semibold text-white shadow-lg dark:from-white/15 dark:to-white/5">
        {{ data.owner.charAt(0).toUpperCase() }}
      </span>
      <h1 class="mt-4 text-3xl font-semibold">Status layanan {{ data.owner }}</h1>
      <p class="mt-1 text-sm text-slate-500">Diperbarui {{ formatDateTime(updatedAt) }}</p>
    </div>

    <div class="mt-10 flex items-center gap-3 rounded-2xl bg-gradient-to-r px-6 py-5 text-lg font-semibold text-white shadow-lg" :class="banner.cls" role="status">
      <component :is="banner.icon" class="size-6 shrink-0" />
      {{ banner.text }}
    </div>

    <ul v-if="data.monitors.length" class="card mt-8 divide-y divide-slate-100 dark:divide-white/5">
      <li v-for="m in data.monitors" :key="m.id" class="px-5 py-5 sm:px-6">
        <div class="mb-3 flex items-center justify-between gap-4">
          <span class="font-semibold text-slate-900 dark:text-white">{{ m.name }}</span>
          <span class="flex items-center gap-3">
            <span class="text-sm text-slate-500 tabular-nums">{{ formatUptime(m.uptime_30d) }}</span>
            <StatusBadge :status="m.status" />
          </span>
        </div>
        <UptimeDays :days="m.daily" />
      </li>
    </ul>

    <section class="mt-14" aria-labelledby="past-incidents">
      <h2 id="past-incidents" class="text-xl font-semibold">Insiden 30 hari terakhir</h2>
      <div v-if="incidents.length === 0" class="card mt-4 px-6 py-8 text-center text-sm text-slate-500">
        Tidak ada insiden. Semua lancar. ✨
      </div>
      <ol v-else class="mt-5 space-y-3">
        <li v-for="(i, idx) in incidents" :key="idx" class="card flex items-start gap-4 px-5 py-4 text-sm">
          <span class="mt-1.5 size-2.5 shrink-0 rounded-full" :class="i.resolved_at ? 'bg-emerald-500' : 'bg-red-500'" />
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-slate-900 dark:text-white">{{ i.name }}</p>
            <p class="mt-0.5 text-slate-500">
              <time :datetime="i.started_at">{{ formatDateTime(i.started_at) }}</time> ·
              <span :class="i.resolved_at ? '' : 'font-medium text-red-600 dark:text-red-400'">
                {{ i.resolved_at ? `pulih setelah ${formatDuration(i.duration_seconds)}` : 'masih berlangsung' }}
              </span>
            </p>
          </div>
        </li>
      </ol>
    </section>
  </template>
</template>
