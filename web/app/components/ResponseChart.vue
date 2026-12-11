<script setup lang="ts">
import type { MonitorCheck } from '~/types'

/**
 * Grafik area response time berbasis SVG (tanpa library).
 * Garis merah tipis = cek gagal.
 */
const props = defineProps<{ checks: MonitorCheck[] }>()

const W = 800
const H = 240
const PAD = { top: 16, right: 8, bottom: 28, left: 52 }
const uid = useId()

const hovered = ref<number | null>(null)

const chart = computed(() => {
  const points = props.checks
  if (points.length === 0) return null

  const times = points.map(c => new Date(c.checked_at).getTime())
  const minT = Math.min(...times)
  const maxT = Math.max(...times)
  const top = niceMax(Math.max(100, ...points.map(c => c.response_time_ms ?? 0)))

  const x = (t: number) => PAD.left + (maxT === minT ? 0.5 : (t - minT) / (maxT - minT)) * (W - PAD.left - PAD.right)
  const y = (ms: number) => H - PAD.bottom - (ms / top) * (H - PAD.top - PAD.bottom)
  const base = H - PAD.bottom

  const coords = points.map((c, i) => ({
    x: x(times[i]!),
    y: c.response_time_ms === null ? base : y(c.response_time_ms),
    check: c,
  }))

  const ok = coords.filter(p => p.check.response_time_ms !== null)
  const line = smoothPath(ok.map(p => [p.x, p.y]))
  const area = ok.length ? `${line} L${ok.at(-1)!.x},${base} L${ok[0]!.x},${base} Z` : ''

  const ticks = [0, 0.25, 0.5, 0.75, 1].map(f => ({ y: y(top * f), label: `${Math.round(top * f)} ms` }))

  const xLabels = [0, 0.5, 1].map(f => {
    const t = minT + (maxT - minT) * f
    const span = maxT - minT
    const fmt = span > 2 * 86_400_000
      ? { day: 'numeric', month: 'short' } as const
      : { hour: '2-digit', minute: '2-digit' } as const
    return { x: x(t), label: new Intl.DateTimeFormat('id', fmt).format(t), anchor: f === 0 ? 'start' : f === 1 ? 'end' : 'middle' }
  })

  return { coords, line, area, ticks, xLabels, base }
})

/** Bulatkan batas atas sumbu Y ke angka yang enak dibaca. */
function niceMax(v: number) {
  const steps = [100, 150, 200, 250, 300, 400, 500, 600, 800, 1000, 1500, 2000, 3000, 5000, 10000, 30000]
  return steps.find(s => s >= v * 1.1) ?? Math.ceil(v / 1000) * 1000
}

/** Kurva halus (Catmull-Rom → Bézier). */
function smoothPath(pts: number[][]) {
  if (pts.length === 0) return ''
  if (pts.length < 3) return pts.map((p, i) => `${i ? 'L' : 'M'}${p[0]},${p[1]}`).join(' ')
  let d = `M${pts[0]![0]},${pts[0]![1]}`
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[i - 1] ?? pts[i]!
    const p1 = pts[i]!
    const p2 = pts[i + 1]!
    const p3 = pts[i + 2] ?? p2
    const t = 0.18
    d += ` C${p1[0]! + (p2[0]! - p0[0]!) * t},${p1[1]! + (p2[1]! - p0[1]!) * t} ${p2[0]! - (p3[0]! - p1[0]!) * t},${p2[1]! - (p3[1]! - p1[1]!) * t} ${p2[0]},${p2[1]}`
  }
  return d
}

const hoveredPoint = computed(() => (hovered.value === null ? null : chart.value?.coords[hovered.value]))

function onMove(e: PointerEvent) {
  if (!chart.value) return
  const rect = (e.currentTarget as SVGSVGElement).getBoundingClientRect()
  const mx = ((e.clientX - rect.left) / rect.width) * W
  let best = 0
  chart.value.coords.forEach((p, i) => {
    if (Math.abs(p.x - mx) < Math.abs(chart.value!.coords[best]!.x - mx)) best = i
  })
  hovered.value = best
}
</script>

<template>
  <div v-if="!chart" class="flex h-60 flex-col items-center justify-center gap-1 text-sm text-slate-400">
    <span>Belum ada data pada rentang ini.</span>
  </div>
  <div v-else class="relative select-none">
    <svg
      :viewBox="`0 0 ${W} ${H}`"
      class="h-auto w-full overflow-visible"
      role="img"
      :aria-label="`Grafik response time, ${checks.length} pengecekan`"
      @pointermove="onMove"
      @pointerleave="hovered = null"
    >
      <defs>
        <linearGradient :id="`fill-${uid}`" x1="0" x2="0" y1="0" y2="1">
          <stop offset="0%" stop-color="#14b8a6" stop-opacity="0.35" />
          <stop offset="100%" stop-color="#14b8a6" stop-opacity="0" />
        </linearGradient>
      </defs>
      <g v-for="t in chart.ticks" :key="t.label">
        <line :x1="PAD.left" :x2="W - PAD.right" :y1="t.y" :y2="t.y" class="stroke-slate-100 dark:stroke-white/5" />
        <text :x="PAD.left - 10" :y="t.y + 4" text-anchor="end" class="fill-slate-400 text-[11px] dark:fill-slate-500">{{ t.label }}</text>
      </g>
      <text
        v-for="l in chart.xLabels"
        :key="l.label + l.x"
        :x="l.x"
        :y="H - 6"
        :text-anchor="l.anchor"
        class="fill-slate-400 text-[11px] dark:fill-slate-500"
      >{{ l.label }}</text>
      <line
        v-for="(p, i) in chart.coords.filter(p => !p.check.is_up)"
        :key="`f${i}`"
        :x1="p.x" :x2="p.x" :y1="PAD.top" :y2="chart.base"
        class="stroke-red-500/40" stroke-width="2"
      />
      <path :d="chart.area" :fill="`url(#fill-${uid})`" />
      <path :d="chart.line" fill="none" class="stroke-brand-500" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round" />
      <g v-if="hoveredPoint">
        <line :x1="hoveredPoint.x" :x2="hoveredPoint.x" :y1="PAD.top" :y2="chart.base" class="stroke-slate-300 dark:stroke-white/20" stroke-dasharray="4 4" />
        <circle :cx="hoveredPoint.x" :cy="hoveredPoint.y" r="9" class="fill-brand-500/20" />
        <circle :cx="hoveredPoint.x" :cy="hoveredPoint.y" r="4.5" class="fill-white stroke-brand-600 dark:fill-ink-900" stroke-width="2.5" />
      </g>
    </svg>
    <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
      <div
        v-if="hoveredPoint"
        class="pointer-events-none absolute top-2 z-10 rounded-xl border border-white/10 bg-slate-900/95 px-3 py-2 text-xs text-white shadow-xl backdrop-blur"
        :style="{ left: `${(hoveredPoint.x / W) * 100}%`, transform: hoveredPoint.x > W / 2 ? 'translateX(calc(-100% - 12px))' : 'translateX(12px)' }"
      >
        <div class="flex items-center gap-2 font-semibold">
          <span class="size-2 rounded-full" :class="hoveredPoint.check.is_up ? 'bg-emerald-400' : 'bg-red-400'" />
          {{ hoveredPoint.check.response_time_ms !== null ? `${hoveredPoint.check.response_time_ms} ms` : 'Gagal' }}
          <span v-if="hoveredPoint.check.status_code" class="font-normal text-slate-400">HTTP {{ hoveredPoint.check.status_code }}</span>
        </div>
        <div class="mt-0.5 text-slate-400">{{ formatDateTime(hoveredPoint.check.checked_at) }}</div>
        <div v-if="hoveredPoint.check.error" class="mt-1 max-w-56 text-red-300">{{ hoveredPoint.check.error }}</div>
      </div>
    </Transition>
  </div>
</template>
