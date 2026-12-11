<script setup lang="ts">
defineProps<{ label: string; value: string | number; tone?: 'default' | 'good' | 'bad' }>()
</script>

<template>
  <div class="card p-4">
    <p class="text-sm text-slate-500">{{ label }}</p>
    <p
      class="mt-1 text-2xl font-semibold tabular-nums"
      :class="{ 'text-emerald-600': tone === 'good', 'text-red-600': tone === 'bad', 'text-slate-900': !tone || tone === 'default' }"
    >
      {{ value }}
    </p>
  </div>
</template>
