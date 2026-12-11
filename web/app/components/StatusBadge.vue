<script setup lang="ts">
import type { MonitorStatus } from '~/types'

// Catatan: prop boolean yang tidak diisi otomatis bernilai false di Vue, jadi default harus eksplisit.
const props = withDefaults(defineProps<{ status: MonitorStatus; active?: boolean }>(), { active: true })

const view = computed(() => {
  if (props.active === false) return { label: 'Dijeda', dot: 'bg-slate-400', cls: 'bg-slate-100 text-slate-600' }
  return {
    up: { label: 'Up', dot: 'bg-emerald-500', cls: 'bg-emerald-50 text-emerald-700' },
    down: { label: 'Down', dot: 'bg-red-500 animate-pulse', cls: 'bg-red-50 text-red-700' },
    pending: { label: 'Menunggu', dot: 'bg-amber-400', cls: 'bg-amber-50 text-amber-700' },
  }[props.status]
})
</script>

<template>
  <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium" :class="view.cls">
    <span class="size-2 rounded-full" :class="view.dot" aria-hidden="true" />
    {{ view.label }}
  </span>
</template>
