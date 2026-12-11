<script setup lang="ts">
import type { Component } from 'vue'

withDefaults(defineProps<{
  label: string
  value: string | number
  icon?: Component
  tone?: 'default' | 'good' | 'bad' | 'brand'
  hint?: string
}>(), { tone: 'default' })

const tones = {
  default: 'bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-300',
  brand: 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300',
  good: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
  bad: 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400',
}
</script>

<template>
  <div class="card p-5">
    <div class="flex items-center justify-between gap-3">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ label }}</p>
      <span v-if="icon" class="grid size-9 place-items-center rounded-xl" :class="tones[tone]">
        <component :is="icon" class="size-[18px]" aria-hidden="true" />
      </span>
    </div>
    <p
      class="mt-2 text-3xl font-semibold tracking-tight tabular-nums"
      :class="tone === 'bad' ? 'text-red-600 dark:text-red-400' : tone === 'good' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
    >
      {{ value }}
    </p>
    <p v-if="hint" class="mt-1 text-xs text-slate-500 dark:text-slate-500">{{ hint }}</p>
  </div>
</template>
