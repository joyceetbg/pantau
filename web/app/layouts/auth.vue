<template>
  <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-brand-50 to-slate-100 px-4 py-10">
    <div class="w-full max-w-md">
      <NuxtLink to="/" class="mb-6 flex items-center justify-center gap-2 text-xl font-semibold text-slate-900">
        <img src="/favicon.svg" alt="" class="size-8">
        Pantau
      </NuxtLink>
      <div class="card p-6 sm:p-8">
        <slot />
      </div>
    </div>
  </div>
</template>
