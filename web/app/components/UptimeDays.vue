<script setup lang="ts">
/** Bar uptime per hari (gaya status page): hijau ≥ 99.5%, kuning ≥ 95%, merah di bawahnya. */
defineProps<{ days: { date: string; uptime: number | null }[] }>()

function color(u: number | null) {
  if (u === null) return 'bg-slate-200 dark:bg-white/10'
  if (u >= 99.5) return 'bg-emerald-400 dark:bg-emerald-500/80'
  if (u >= 95) return 'bg-amber-400'
  return 'bg-red-500'
}

function label(d: { date: string; uptime: number | null }) {
  const date = new Intl.DateTimeFormat('id', { day: 'numeric', month: 'short' }).format(new Date(d.date))
  return `${date}: ${d.uptime === null ? 'tidak ada data' : `${d.uptime}% uptime`}`
}
</script>

<template>
  <div>
    <div class="flex h-8 items-stretch gap-[3px]">
      <span
        v-for="d in days"
        :key="d.date"
        class="group relative flex-1 rounded-[3px] transition hover:opacity-80"
        :class="color(d.uptime)"
        :title="label(d)"
      >
        <span class="sr-only">{{ label(d) }}</span>
      </span>
    </div>
    <div class="mt-1.5 flex justify-between text-[11px] text-slate-400 dark:text-slate-500">
      <span>{{ days.length }} hari lalu</span>
      <span>Hari ini</span>
    </div>
  </div>
</template>
