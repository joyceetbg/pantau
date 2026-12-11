/** Halaman login/daftar: jika sudah login, langsung ke dashboard. */
export default defineNuxtRouteMiddleware(() => {
  const { isLoggedIn } = useAuth()
  if (isLoggedIn.value) return navigateTo('/')
})
