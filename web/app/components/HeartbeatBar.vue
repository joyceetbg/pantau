<script setup lang="ts">
import type { Heartbeat } from '~/types'

/**
 * Deretan bar kecil: tiap bar = satu pengecekan (hijau = up, merah = down).
 * Slot kosong di kiri jika data belum sebanyak `slots`.
 */
const props = withDefaults(defineProps<{ beats: Heartbeat[]; slots?: number; tall?: boolean }>(), { slots: 40 })

const cells = computed(() => {
  const data = props.beats.slice(-props.slots)
  return [...Array.from({ length: props.slots - data.length }, () => null), ...data]
})

const downCount = computed(() => props.beats.filter(b => !b.is_up).length)
</script>

<template>
  <div
    class="flex items-end gap-[3px]"
    :class="tall ? 'h-9' : 'h-6'"
    role="img"
    :aria-label="`${beats.length} cek terakhir, ${downCount} gagal`"
  >
    <span
      v-for="(b, i) in cells"
      :key="i"
      class="h-full flex-1 rounded-[3px] transition-transform hover:scale-y-110"
      :class="b === null ? 'bg-slate-100 dark:bg-white/5' : b.is_up ? 'bg-emerald-400 dark:bg-emerald-500/80' : 'bg-red-500'"
      :title="b ? `${b.is_up ? 'Up' : 'Down'}${b.response_time_ms ? ` · ${b.response_time_ms} ms` : ''} · ${formatDateTime(b.checked_at)}` : 'Belum ada data'"
    />
  </div>
</template>
