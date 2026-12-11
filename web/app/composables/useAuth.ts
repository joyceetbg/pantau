import type { User } from '~/types'

interface AuthResponse {
  user: User
  token: string
}

export function useAuth() {
  const user = useState<User | null>('auth-user', () => null)
  const token = useAuthToken()
  const api = useApi()

  const isLoggedIn = computed(() => !!token.value)

  async function login(email: string, password: string) {
    const res = await api<AuthResponse>('/login', { method: 'POST', body: { email, password } })
    token.value = res.token
    user.value = res.user
  }

  async function register(payload: {
    name: string
    username: string
    email: string
    password: string
    password_confirmation: string
  }) {
    const res = await api<AuthResponse>('/register', { method: 'POST', body: payload })
    token.value = res.token
    user.value = res.user
  }

  async function fetchUser() {
    if (!token.value || user.value) return
    const res = await api<{ user: User }>('/me')
    user.value = res.user
  }

  async function logout() {
    try {
      await api('/logout', { method: 'POST' })
    } finally {
      token.value = null
      user.value = null
      await navigateTo('/login')
    }
  }

  return { user, isLoggedIn, login, register, fetchUser, logout }
}
