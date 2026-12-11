<script setup lang="ts">
const model = defineModel<boolean>({ required: true })
defineProps<{ label: string; description?: string }>()
const id = useId()
</script>

<template>
  <div class="flex items-start justify-between gap-4 rounded-xl border border-slate-200 p-4 dark:border-white/10">
    <label :for="id" class="cursor-pointer text-sm">
      <span class="font-medium text-slate-900 dark:text-white">{{ label }}</span>
      <span v-if="description" class="mt-0.5 block text-slate-500 dark:text-slate-400">{{ description }}</span>
    </label>
    <button
      :id="id"
      type="button"
      role="switch"
      :aria-checked="model"
      class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
      :class="model ? 'bg-brand-600' : 'bg-slate-200 dark:bg-white/15'"
      @click="model = !model"
    >
      <span
        class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition-transform"
        :class="model ? 'translate-x-5' : 'translate-x-0'"
      />
    </button>
  </div>
</template>
