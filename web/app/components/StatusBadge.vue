<script setup lang="ts">
import type { MonitorStatus } from '~/types'

// Catatan: prop boolean yang tidak diisi otomatis bernilai false di Vue, jadi default harus eksplisit.
const props = withDefaults(defineProps<{ status: MonitorStatus; active?: boolean }>(), { active: true })

const view = computed(() => {
  if (props.active === false) {
    return { label: 'Dijeda', dot: 'bg-slate-400', ping: false, cls: 'bg-slate-100 text-slate-600 ring-slate-200 dark:bg-white/5 dark:text-slate-400 dark:ring-white/10' }
  }
  return {
    up: { label: 'Up', dot: 'bg-emerald-500', ping: true, cls: 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20' },
    down: { label: 'Down', dot: 'bg-red-500', ping: true, cls: 'bg-red-50 text-red-700 ring-red-200 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/20' },
    pending: { label: 'Menunggu', dot: 'bg-amber-400', ping: false, cls: 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20' },
  }[props.status]
})
</script>

<template>
  <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset" :class="view.cls">
    <span class="relative flex size-2" aria-hidden="true">
      <span v-if="view.ping" class="absolute inline-flex size-full animate-ping rounded-full opacity-60" :class="view.dot" />
      <span class="relative inline-flex size-2 rounded-full" :class="view.dot" />
    </span>
    {{ view.label }}
  </span>
</template>
