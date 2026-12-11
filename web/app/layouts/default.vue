<script setup lang="ts">
const { user, logout } = useAuth()
</script>

<template>
  <div class="min-h-screen">
    <header class="border-b border-slate-200 bg-white">
      <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3" aria-label="Navigasi utama">
        <NuxtLink to="/" class="flex items-center gap-2 font-semibold text-slate-900">
          <img src="/favicon.svg" alt="" class="size-7">
          Pantau
        </NuxtLink>
        <div class="flex items-center gap-3 text-sm">
          <NuxtLink
            v-if="user"
            :to="`/status/${user.username}`"
            class="hidden text-slate-600 hover:text-slate-900 sm:inline"
            target="_blank"
          >
            Halaman status ↗
          </NuxtLink>
          <span v-if="user" class="hidden text-slate-400 sm:inline">|</span>
          <span v-if="user" class="text-slate-700">{{ user.name }}</span>
          <button type="button" class="btn-secondary px-3 py-1.5" @click="logout">Keluar</button>
        </div>
      </nav>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8">
      <slot />
    </main>
  </div>
</template>
