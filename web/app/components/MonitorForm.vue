<script setup lang="ts">
import type { MonitorInput, ValidationErrors } from '~/types'

const props = defineProps<{
  initial?: Partial<MonitorInput>
  submitLabel: string
  errors?: ValidationErrors | null
  pending?: boolean
  cancelTo?: string
}>()

const emit = defineEmits<{ submit: [value: MonitorInput] }>()

const form = reactive<MonitorInput>({
  name: '',
  url: 'https://',
  method: 'GET',
  expected_status: 200,
  interval_minutes: 5,
  timeout_seconds: 10,
  is_active: true,
  is_public: false,
  ...props.initial,
})

const intervals = [
  { value: 1, label: '1 mnt' },
  { value: 5, label: '5 mnt' },
  { value: 15, label: '15 mnt' },
  { value: 30, label: '30 mnt' },
  { value: 60, label: '1 jam' },
]
const methods = ['GET', 'HEAD', 'POST'] as const
const err = (field: keyof MonitorInput) => props.errors?.[field]?.[0]
</script>

<template>
  <form class="space-y-8" novalidate @submit.prevent="emit('submit', { ...form })">
    <section class="space-y-5">
      <div>
        <label for="name" class="label">Nama monitor</label>
        <input id="name" v-model="form.name" class="input" placeholder="Website Kampus" required maxlength="100" :aria-invalid="!!err('name')">
        <p v-if="err('name')" class="field-error">{{ err('name') }}</p>
      </div>

      <div>
        <label for="url" class="label">URL</label>
        <div class="flex rounded-xl shadow-sm">
          <select
            v-model="form.method"
            aria-label="Metode HTTP"
            class="rounded-l-xl border border-r-0 border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-600 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-slate-300"
          >
            <option v-for="m in methods" :key="m">{{ m }}</option>
          </select>
          <input
            id="url"
            v-model="form.url"
            type="url"
            class="input rounded-l-none font-mono shadow-none"
            placeholder="https://contoh.com/api/health"
            required
            :aria-invalid="!!err('url')"
          >
        </div>
        <p v-if="err('url')" class="field-error">{{ err('url') }}</p>
      </div>
    </section>

    <section class="space-y-5">
      <div>
        <span id="interval-label" class="label">Interval pengecekan</span>
        <div class="grid grid-cols-5 gap-2" role="radiogroup" aria-labelledby="interval-label">
          <button
            v-for="i in intervals"
            :key="i.value"
            type="button"
            role="radio"
            :aria-checked="form.interval_minutes === i.value"
            class="rounded-xl border px-2 py-2.5 text-sm font-medium transition"
            :class="form.interval_minutes === i.value
              ? 'border-brand-500 bg-brand-50 text-brand-700 ring-4 ring-brand-500/10 dark:bg-brand-500/10 dark:text-brand-300'
              : 'border-slate-200 text-slate-600 hover:border-slate-300 dark:border-white/10 dark:text-slate-400 dark:hover:border-white/20'"
            @click="form.interval_minutes = i.value"
          >
            {{ i.label }}
          </button>
        </div>
        <p v-if="err('interval_minutes')" class="field-error">{{ err('interval_minutes') }}</p>
      </div>

      <div class="grid gap-5 sm:grid-cols-2">
        <div>
          <label for="expected_status" class="label">Status code yang diharapkan</label>
          <input id="expected_status" v-model.number="form.expected_status" type="number" min="100" max="599" class="input" :aria-invalid="!!err('expected_status')">
          <p v-if="err('expected_status')" class="field-error">{{ err('expected_status') }}</p>
        </div>
        <div>
          <label for="timeout" class="label">Timeout (detik)</label>
          <input id="timeout" v-model.number="form.timeout_seconds" type="number" min="1" max="30" class="input" :aria-invalid="!!err('timeout_seconds')">
          <p v-if="err('timeout_seconds')" class="field-error">{{ err('timeout_seconds') }}</p>
        </div>
      </div>
    </section>

    <section class="space-y-3">
      <ToggleSwitch v-model="form.is_active" label="Aktif" description="Matikan untuk menjeda pengecekan, misalnya saat maintenance." />
      <ToggleSwitch v-model="form.is_public" label="Tampilkan di halaman status publik" description="Hanya nama dan status yang ditampilkan, URL tetap dirahasiakan." />
    </section>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end dark:border-white/5">
      <NuxtLink :to="cancelTo ?? '/'" class="btn-secondary">Batal</NuxtLink>
      <button type="submit" class="btn-primary" :disabled="pending">{{ pending ? 'Menyimpan…' : submitLabel }}</button>
    </div>
  </form>
</template>
