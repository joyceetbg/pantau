<script setup lang="ts">
import { Eye, ExternalLink, LayoutDashboard, LogOut } from 'lucide-vue-next'

const { user, logout } = useAuth()
const route = useRoute()
const config = useRuntimeConfig()
const isDemo = computed(() => user.value?.email === config.public.demoEmail)

const initials = computed(() =>
  (user.value?.name ?? '?').split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase(),
)
</script>

<template>
  <div class="relative min-h-screen">
    <!-- Cahaya latar dekoratif -->
    <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[420px] bg-[radial-gradient(ellipse_60%_60%_at_50%_-10%,rgba(20,184,166,0.14),transparent)] dark:bg-[radial-gradient(ellipse_60%_60%_at_50%_-10%,rgba(20,184,166,0.16),transparent)]" />

    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/70 backdrop-blur-xl dark:border-white/[0.06] dark:bg-ink-950/70">
      <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6" aria-label="Navigasi utama">
        <div class="flex items-center gap-8">
          <NuxtLink to="/" aria-label="Pantau, ke dashboard"><AppLogo /></NuxtLink>
          <div class="hidden items-center gap-1 text-sm sm:flex">
            <NuxtLink
              to="/"
              class="inline-flex items-center gap-2 rounded-lg px-3 py-2 font-medium transition"
              :class="route.path === '/' || route.path.startsWith('/monitors')
                ? 'bg-slate-900/5 text-slate-900 dark:bg-white/10 dark:text-white'
                : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
            >
              <LayoutDashboard class="size-4" /> Dashboard
            </NuxtLink>
            <NuxtLink
              v-if="user"
              :to="`/status/${user.username}`"
              target="_blank"
              class="inline-flex items-center gap-2 rounded-lg px-3 py-2 font-medium text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
            >
              Halaman status <ExternalLink class="size-3.5" />
            </NuxtLink>
          </div>
        </div>

        <div class="flex items-center gap-1.5">
          <ThemeToggle />
          <div v-if="user" class="ml-1 flex items-center gap-3 rounded-xl py-1 pr-1 pl-1">
            <span class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-brand-400 to-brand-700 text-xs font-semibold text-white">
              {{ initials }}
            </span>
            <span class="hidden text-sm leading-tight md:block">
              <span class="block font-medium text-slate-900 dark:text-white">{{ user.name }}</span>
              <span class="block text-xs text-slate-500">@{{ user.username }}</span>
            </span>
          </div>
          <button type="button" class="btn-ghost" aria-label="Keluar" title="Keluar" @click="logout">
            <LogOut class="size-[18px]" />
          </button>
        </div>
      </nav>
    </header>

    <div
      v-if="isDemo"
      class="border-b border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200"
      role="note"
    >
      <p class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-2 gap-y-1 px-4 py-2.5 text-sm sm:px-6">
        <Eye class="size-4 shrink-0" />
        <span><strong class="font-semibold">Mode demo:</strong> kamu bisa melihat-lihat dan menekan "Cek sekarang", tapi tidak bisa menambah atau mengubah monitor.</span>
        <button type="button" class="font-semibold underline underline-offset-2 hover:no-underline" @click="logout">Buat akun sendiri →</button>
      </p>
    </div>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
      <slot />
    </main>
  </div>
</template>
