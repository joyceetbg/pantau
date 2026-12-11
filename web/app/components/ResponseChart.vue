<script setup lang="ts">
import type { MonitorCheck } from '~/types'

/**
 * Grafik response time sederhana berbasis SVG (tanpa library).
 * Titik merah = cek gagal.
 */
const props = defineProps<{ checks: MonitorCheck[] }>()

const W = 800
const H = 200
const PAD = { top: 12, right: 12, bottom: 24, left: 48 }

const hovered = ref<number | null>(null)

const chart = computed(() => {
  const points = props.checks
  if (points.length === 0) return null

  const times = points.map(c => new Date(c.checked_at).getTime())
  const minT = Math.min(...times)
  const maxT = Math.max(...times)
  const maxMs = Math.max(100, ...points.map(c => c.response_time_ms ?? 0)) * 1.15

  const x = (t: number) => PAD.left + (maxT === minT ? 0.5 : (t - minT) / (maxT - minT)) * (W - PAD.left - PAD.right)
  const y = (ms: number) => H - PAD.bottom - (ms / maxMs) * (H - PAD.top - PAD.bottom)

  const coords = points.map((c, i) => ({
    x: x(times[i]!),
    y: c.response_time_ms === null ? H - PAD.bottom : y(c.response_time_ms),
    check: c,
  }))

  const line = coords
    .filter(p => p.check.response_time_ms !== null)
    .map((p, i) => `${i === 0 ? 'M' : 'L'}${p.x.toFixed(1)},${p.y.toFixed(1)}`)
    .join(' ')

  const ticks = [0, 0.5, 1].map(f => ({ y: y(maxMs * f / 1.15), label: `${Math.round(maxMs * f / 1.15)} ms` }))

  return { coords, line, ticks }
})

const hoveredPoint = computed(() => (hovered.value === null ? null : chart.value?.coords[hovered.value]))

function onMove(e: MouseEvent) {
  if (!chart.value) return
  const svg = e.currentTarget as SVGSVGElement
  const rect = svg.getBoundingClientRect()
  const mx = ((e.clientX - rect.left) / rect.width) * W
  let best = 0
  chart.value.coords.forEach((p, i) => {
    if (Math.abs(p.x - mx) < Math.abs(chart.value!.coords[best]!.x - mx)) best = i
  })
  hovered.value = best
}
</script>

<template>
  <div v-if="!chart" class="flex h-48 items-center justify-center text-sm text-slate-400">
    Belum ada data pada rentang ini.
  </div>
  <div v-else class="relative">
    <svg
      :viewBox="`0 0 ${W} ${H}`"
      class="h-auto w-full"
      role="img"
      :aria-label="`Grafik response time, ${checks.length} pengecekan`"
      @mousemove="onMove"
      @mouseleave="hovered = null"
    >
      <g v-for="t in chart.ticks" :key="t.label">
        <line :x1="PAD.left" :x2="W - PAD.right" :y1="t.y" :y2="t.y" class="stroke-slate-200" stroke-dasharray="3 3" />
        <text :x="PAD.left - 6" :y="t.y + 4" text-anchor="end" class="fill-slate-400 text-[11px]">{{ t.label }}</text>
      </g>
      <path :d="chart.line" fill="none" class="stroke-brand-600" stroke-width="2" stroke-linejoin="round" />
      <circle
        v-for="(p, i) in chart.coords.filter(p => !p.check.is_up)"
        :key="`f${i}`"
        :cx="p.x"
        :cy="p.y"
        r="4"
        class="fill-red-500"
      />
      <g v-if="hoveredPoint">
        <line :x1="hoveredPoint.x" :x2="hoveredPoint.x" :y1="PAD.top" :y2="H - PAD.bottom" class="stroke-slate-300" />
        <circle :cx="hoveredPoint.x" :cy="hoveredPoint.y" r="4.5" class="fill-white stroke-brand-700" stroke-width="2" />
      </g>
    </svg>
    <div
      v-if="hoveredPoint"
      class="pointer-events-none absolute top-0 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs text-white shadow"
      :style="{ left: `${(hoveredPoint.x / W) * 100}%`, transform: hoveredPoint.x > W / 2 ? 'translateX(-105%)' : 'translateX(5%)' }"
    >
      <div class="font-medium">
        {{ hoveredPoint.check.response_time_ms !== null ? `${hoveredPoint.check.response_time_ms} ms` : 'Gagal' }}
        <span v-if="hoveredPoint.check.status_code" class="text-slate-300">· {{ hoveredPoint.check.status_code }}</span>
      </div>
      <div class="text-slate-300">{{ formatDateTime(hoveredPoint.check.checked_at) }}</div>
      <div v-if="hoveredPoint.check.error" class="max-w-56 text-red-300">{{ hoveredPoint.check.error }}</div>
    </div>
  </div>
</template>
