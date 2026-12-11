<script setup lang="ts">
import { Moon, Sun } from 'lucide-vue-next'

const colorMode = useColorMode()
const isDark = computed(() => colorMode.value === 'dark')

function toggle() {
  colorMode.preference = isDark.value ? 'light' : 'dark'
}
</script>

<template>
  <ClientOnly>
    <button
      type="button"
      class="btn-ghost"
      :aria-label="isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
      :title="isDark ? 'Mode terang' : 'Mode gelap'"
      @click="toggle"
    >
      <Sun v-if="isDark" class="size-[18px]" />
      <Moon v-else class="size-[18px]" />
    </button>
    <template #fallback>
      <span class="inline-block size-[38px]" />
    </template>
  </ClientOnly>
</template>
