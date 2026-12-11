<template>
  <div class="min-h-screen">
    <main class="mx-auto max-w-3xl px-4 py-10">
      <slot />
    </main>
    <footer class="pb-8 text-center text-xs text-slate-400">
      Dipantau oleh <NuxtLink to="/" class="underline hover:text-slate-600">Pantau</NuxtLink>
    </footer>
  </div>
</template>
