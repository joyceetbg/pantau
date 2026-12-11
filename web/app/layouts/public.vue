<template>
  <div class="relative min-h-screen">
    <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[360px] bg-[radial-gradient(ellipse_60%_60%_at_50%_-10%,rgba(20,184,166,0.14),transparent)]" />
    <div class="absolute top-4 right-4"><ThemeToggle /></div>
    <main class="mx-auto max-w-3xl px-4 py-12 sm:py-16">
      <slot />
    </main>
    <footer class="pb-10 text-center text-xs text-slate-400">
      Dipantau dengan <NuxtLink to="/" class="font-medium text-slate-500 hover:text-brand-600 dark:text-slate-400">Pantau</NuxtLink>
    </footer>
  </div>
</template>
