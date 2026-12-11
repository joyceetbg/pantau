<script setup lang="ts">
import type { MonitorInput, ValidationErrors } from '~/types'

const props = defineProps<{
  initial?: Partial<MonitorInput>
  submitLabel: string
  errors?: ValidationErrors | null
  pending?: boolean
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

const intervals = [1, 5, 15, 30, 60]
const err = (field: keyof MonitorInput) => props.errors?.[field]?.[0]
</script>

<template>
  <form class="space-y-5" novalidate @submit.prevent="emit('submit', { ...form })">
    <div>
      <label for="name" class="label">Nama</label>
      <input id="name" v-model="form.name" class="input" placeholder="Website Kampus" required maxlength="100" :aria-invalid="!!err('name')">
      <p v-if="err('name')" class="field-error">{{ err('name') }}</p>
    </div>

    <div>
      <label for="url" class="label">URL</label>
      <input id="url" v-model="form.url" type="url" class="input font-mono" placeholder="https://contoh.com/api/health" required :aria-invalid="!!err('url')">
      <p v-if="err('url')" class="field-error">{{ err('url') }}</p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
      <div>
        <label for="method" class="label">Metode HTTP</label>
        <select id="method" v-model="form.method" class="input">
          <option>GET</option>
          <option>HEAD</option>
          <option>POST</option>
        </select>
      </div>
      <div>
        <label for="expected_status" class="label">Status code yang diharapkan</label>
        <input id="expected_status" v-model.number="form.expected_status" type="number" min="100" max="599" class="input">
        <p v-if="err('expected_status')" class="field-error">{{ err('expected_status') }}</p>
      </div>
      <div>
        <label for="interval" class="label">Interval cek</label>
        <select id="interval" v-model.number="form.interval_minutes" class="input">
          <option v-for="i in intervals" :key="i" :value="i">Setiap {{ i }} menit</option>
        </select>
        <p v-if="err('interval_minutes')" class="field-error">{{ err('interval_minutes') }}</p>
      </div>
      <div>
        <label for="timeout" class="label">Timeout (detik)</label>
        <input id="timeout" v-model.number="form.timeout_seconds" type="number" min="1" max="30" class="input">
        <p v-if="err('timeout_seconds')" class="field-error">{{ err('timeout_seconds') }}</p>
      </div>
    </div>

    <fieldset class="space-y-3">
      <legend class="label">Pengaturan</legend>
      <label class="flex items-start gap-3">
        <input v-model="form.is_active" type="checkbox" class="mt-0.5 size-4 accent-brand-700">
        <span class="text-sm">
          <span class="font-medium">Aktif</span>
          <span class="block text-slate-500">Matikan untuk menjeda pengecekan, misalnya saat maintenance.</span>
        </span>
      </label>
      <label class="flex items-start gap-3">
        <input v-model="form.is_public" type="checkbox" class="mt-0.5 size-4 accent-brand-700">
        <span class="text-sm">
          <span class="font-medium">Tampilkan di halaman status publik</span>
          <span class="block text-slate-500">Hanya nama dan status yang ditampilkan, URL tetap dirahasiakan.</span>
        </span>
      </label>
    </fieldset>

    <div class="flex gap-3 pt-2">
      <button type="submit" class="btn-primary" :disabled="pending">{{ pending ? 'Menyimpan…' : submitLabel }}</button>
      <NuxtLink to="/" class="btn-secondary">Batal</NuxtLink>
    </div>
  </form>
</template>
