<script setup lang="ts">
import { BellRing, Globe, LineChart } from 'lucide-vue-next'

const features = [
  { icon: Globe, text: 'Cek website & API secara berkala, dari 1 menit sekali' },
  { icon: BellRing, text: 'Insiden tercatat otomatis saat layanan down' },
  { icon: LineChart, text: 'Grafik response time & uptime 30 hari' },
]

// Data dekoratif untuk pratinjau di panel kiri.
const demoBeats = Array.from({ length: 32 }, (_, i) => ({
  is_up: i !== 21 && i !== 22,
  response_time_ms: 180,
  checked_at: new Date(Date.UTC(2026, 0, 1, 0, i)).toISOString(),
}))
</script>

<template>
  <div class="grid min-h-screen lg:grid-cols-2">
    <!-- Panel brand -->
    <aside class="relative hidden overflow-hidden bg-ink-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
      <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(20,184,166,0.35),transparent_45%),radial-gradient(circle_at_80%_80%,rgba(16,185,129,0.18),transparent_45%)]" />
      <div class="absolute inset-0 [background-image:linear-gradient(rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.04)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]" />

      <NuxtLink to="/" class="relative [&_span]:!text-white"><AppLogo size="lg" /></NuxtLink>

      <div class="relative max-w-md">
        <h2 class="text-4xl leading-tight font-semibold !text-white">
          Tahu lebih dulu saat website kamu bermasalah.
        </h2>
        <ul class="mt-8 space-y-4">
          <li v-for="f in features" :key="f.text" class="flex items-center gap-3 text-slate-300">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/10 ring-1 ring-white/10">
              <component :is="f.icon" class="size-[18px] text-brand-300" />
            </span>
            {{ f.text }}
          </li>
        </ul>

        <div class="mt-10 rounded-2xl border border-white/10 bg-white/5 p-5 backdrop-blur">
          <div class="flex items-center justify-between text-sm">
            <span class="font-medium">api.tokoku.id</span>
            <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs text-emerald-300">99.8% uptime</span>
          </div>
          <HeartbeatBar class="mt-4" :beats="demoBeats" :slots="32" />
        </div>
      </div>

      <p class="relative text-sm text-slate-500">© {{ new Date().getFullYear() }} Pantau</p>
    </aside>

    <!-- Form -->
    <div class="relative flex items-center justify-center px-4 py-12 sm:px-8">
      <div class="absolute top-4 right-4"><ThemeToggle /></div>
      <div class="w-full max-w-sm animate-fade-up">
        <NuxtLink to="/" class="mb-10 inline-block lg:hidden"><AppLogo size="lg" /></NuxtLink>
        <slot />
      </div>
    </div>
  </div>
</template>
