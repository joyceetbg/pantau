<script setup lang="ts">
withDefaults(defineProps<{ size?: 'sm' | 'lg' }>(), { size: 'sm' })
</script>

<template>
  <span class="inline-flex items-center gap-2.5 font-semibold tracking-tight text-slate-900 dark:text-white">
    <span
      class="grid place-items-center rounded-xl bg-gradient-to-br from-brand-400 to-brand-700 text-white shadow-[0_6px_16px_-6px_rgba(13,148,136,0.7)]"
      :class="size === 'lg' ? 'size-10' : 'size-8'"
    >
      <svg viewBox="0 0 24 24" :class="size === 'lg' ? 'size-6' : 'size-5'" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M3 12.5h4l2.5-5.5 4 11 2.5-5.5H21" />
      </svg>
    </span>
    <span :class="size === 'lg' ? 'text-2xl' : 'text-lg'">Pantau</span>
  </span>
</template>
