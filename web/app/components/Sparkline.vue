<script setup lang="ts">
/** Grafik garis mini untuk kartu monitor. */
const props = defineProps<{ values: (number | null)[] }>()
const uid = useId()

const path = computed(() => {
  const vals = props.values.filter((v): v is number => v !== null)
  if (vals.length < 2) return null
  const max = Math.max(...vals) * 1.1
  const min = Math.min(...vals) * 0.9
  const pts = vals.map((v, i) => [(i / (vals.length - 1)) * 100, 28 - ((v - min) / (max - min || 1)) * 26])
  const line = pts.map((p, i) => `${i ? 'L' : 'M'}${p[0]!.toFixed(1)},${p[1]!.toFixed(1)}`).join(' ')
  return { line, area: `${line} L100,30 L0,30 Z` }
})
</script>

<template>
  <svg v-if="path" viewBox="0 0 100 30" preserveAspectRatio="none" class="h-8 w-full" aria-hidden="true">
    <defs>
      <linearGradient :id="`sp-${uid}`" x1="0" x2="0" y1="0" y2="1">
        <stop offset="0%" stop-color="#14b8a6" stop-opacity="0.3" />
        <stop offset="100%" stop-color="#14b8a6" stop-opacity="0" />
      </linearGradient>
    </defs>
    <path :d="path.area" :fill="`url(#sp-${uid})`" />
    <path :d="path.line" fill="none" class="stroke-brand-500" stroke-width="1.5" vector-effect="non-scaling-stroke" />
  </svg>
  <div v-else class="h-8" />
</template>
