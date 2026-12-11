import type { ValidationErrors } from '~/types'

/**
 * Wrapper $fetch yang otomatis menambahkan base URL dan token Bearer.
 * Jika API membalas 401 (token kedaluwarsa/dihapus), token dibuang dan pengguna diarahkan ke /login.
 */
export function useApi() {
  const config = useRuntimeConfig()
  const token = useAuthToken()

  return $fetch.create({
    baseURL: config.public.apiBase,
    headers: { Accept: 'application/json' },
    onRequest({ options }) {
      if (token.value) {
        options.headers.set('Authorization', `Bearer ${token.value}`)
      }
    },
    async onResponseError({ response }) {
      if (response.status === 401 && token.value) {
        token.value = null
        await navigateTo('/login')
      }
    },
  })
}

export function useAuthToken() {
  return useCookie<string | null>('pantau_token', {
    maxAge: 60 * 60 * 24 * 30,
    sameSite: 'lax',
    secure: !import.meta.dev,
  })
}

/** Ambil error validasi dari respons 422 Laravel, atau null jika bukan error validasi. */
export function validationErrors(error: unknown): ValidationErrors | null {
  const e = error as { status?: number; data?: { errors?: ValidationErrors } }
  return e?.status === 422 && e.data?.errors ? e.data.errors : null
}

/** Pesan error yang ramah untuk ditampilkan. */
export function errorMessage(error: unknown): string {
  const e = error as { status?: number; data?: { message?: string } }
  if (!e?.status) return 'Tidak dapat terhubung ke server. Periksa koneksi atau coba lagi nanti.'
  return e.data?.message ?? `Terjadi kesalahan (${e.status}).`
}
