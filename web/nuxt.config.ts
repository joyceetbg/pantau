import tailwindcss from '@tailwindcss/vite'

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  // Deploy di shared hosting (tanpa Node.js): NUXT_SSR=false nuxi generate -> SPA statis
  // yang disajikan Laravel dari folder api/public, satu domain dengan API (tanpa CORS).
  ssr: process.env.NUXT_SSR !== 'false',
  buildDir: process.env.NUXT_BUILD_DIR || '.nuxt',
  modules: ['@nuxtjs/color-mode'],
  css: ['@fontsource-variable/inter', '~/assets/css/main.css'],
  vite: {
    plugins: [tailwindcss()],
  },
  colorMode: {
    classSuffix: '', // menghasilkan class "dark" di <html>
    preference: 'system',
    fallback: 'light',
  },
  runtimeConfig: {
    public: {
      // Override saat deploy dengan env NUXT_PUBLIC_API_BASE
      apiBase: 'http://localhost:8000/api',
      // Harus sama dengan PANTAU_DEMO_EMAIL di API (akun demo hanya-baca)
      demoEmail: 'demo@pantau.test',
    },
  },
  app: {
    pageTransition: { name: 'page', mode: 'out-in' },
    head: {
      htmlAttrs: { lang: 'id' },
      title: 'Pantau',
      titleTemplate: '%s · Pantau',
      meta: [
        { name: 'description', content: 'Pantau uptime website dan API kamu.' },
        { name: 'theme-color', content: '#0d9488' },
      ],
      link: [{ rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' }],
    },
  },
})
