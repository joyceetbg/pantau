export type MonitorStatus = 'pending' | 'up' | 'down'

export interface User {
  id: number
  name: string
  username: string
  email: string
}

export interface Incident {
  id: number
  cause: string
  started_at: string
  resolved_at: string | null
  is_ongoing: boolean
  duration_seconds: number
}

export interface Monitor {
  id: number
  name: string
  url: string
  method: 'GET' | 'HEAD' | 'POST'
  expected_status: number
  interval_minutes: number
  timeout_seconds: number
  is_active: boolean
  is_public: boolean
  status: MonitorStatus
  last_checked_at: string | null
  ssl_expires_at: string | null
  ssl_checked_at: string | null
  ssl_error: string | null
  uptime?: Partial<Record<'24h' | '7d' | '30d', number | null>>
  avg_response_time_ms?: number | null
  heartbeat?: Heartbeat[]
  open_incident?: Incident | null
  created_at: string
}

export interface Heartbeat {
  is_up: boolean
  response_time_ms: number | null
  checked_at: string
}

export interface MonitorCheck {
  id: number
  is_up: boolean
  status_code: number | null
  response_time_ms: number | null
  error: string | null
  checked_at: string
}

export type MonitorInput = Pick<
  Monitor,
  'name' | 'url' | 'method' | 'expected_status' | 'interval_minutes' | 'timeout_seconds' | 'is_active' | 'is_public'
>

/** Error validasi Laravel (HTTP 422). */
export type ValidationErrors = Record<string, string[]>
