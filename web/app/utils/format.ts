const rtf = new Intl.RelativeTimeFormat('id', { numeric: 'auto' })

export function timeAgo(date: string | null | undefined): string {
  if (!date) return 'belum pernah'
  const diff = (new Date(date).getTime() - Date.now()) / 1000
  const abs = Math.abs(diff)
  if (abs < 60) return rtf.format(Math.round(diff), 'second')
  if (abs < 3600) return rtf.format(Math.round(diff / 60), 'minute')
  if (abs < 86400) return rtf.format(Math.round(diff / 3600), 'hour')
  return rtf.format(Math.round(diff / 86400), 'day')
}

export function formatDateTime(date: string | null | undefined): string {
  if (!date) return '-'
  return new Intl.DateTimeFormat('id', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(new Date(date))
}

export function formatDuration(seconds: number): string {
  if (seconds < 60) return `${seconds} dtk`
  const m = Math.floor(seconds / 60)
  if (m < 60) return `${m} mnt`
  const h = Math.floor(m / 60)
  if (h < 24) return `${h} jam ${m % 60} mnt`
  return `${Math.floor(h / 24)} hari ${h % 24} jam`
}

export function formatUptime(value: number | null | undefined): string {
  return value === null || value === undefined ? '–' : `${value.toFixed(value === 100 ? 0 : 2)}%`
}
