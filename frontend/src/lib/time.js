export const HOUR = 60 * 60 * 1000
export const MINUTE = 60 * 1000
const DAY = 24 * HOUR

function timeFmt(ms) {
  return new Date(ms).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

function startOfDay(ms) {
  const d = new Date(ms)
  d.setHours(0, 0, 0, 0)
  return d.getTime()
}

export function formatDuration(hours) {
  if (hours < 1) return `${Math.max(1, Math.round(hours * 60))} menit`
  if (hours < 10) return `${String(Math.round(hours * 2) / 2).replace('.', ',')} jam`
  if (hours < 48) return `${Math.round(hours)} jam`
  return `${Math.round(hours / 24)} hari`
}

export function formatMenit(menit) {
  return formatDuration(menit / 60)
}

export function formatMoment(ms, now) {
  const dayDiff = Math.round((startOfDay(ms) - startOfDay(now)) / DAY)
  if (dayDiff === 0) return `hari ini ${timeFmt(ms)}`
  if (dayDiff === 1) return `besok ${timeFmt(ms)}`
  if (dayDiff === -1) return `kemarin ${timeFmt(ms)}`
  const date = new Date(ms).toLocaleDateString('id-ID', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
  })
  return `${date} ${timeFmt(ms)}`
}

export function formatTimeLeft(deadline, now) {
  const hours = (deadline - now) / HOUR
  if (hours <= 0) return `Lewat ${formatDuration(-hours)}`
  return `Sisa ${formatDuration(hours)}`
}

export function formatAgo(ms, now) {
  const hours = (now - ms) / HOUR
  if (hours < 1 / 60) return 'baru saja'
  return `${formatDuration(hours)} lalu`
}

export const COOKED_TIME_LABELS = {
  just_now: 'Baru saja',
  today_morning: 'Tadi pagi',
  today_noon: 'Tadi siang',
  today_evening: 'Tadi sore',
  yesterday_noon: 'Kemarin siang',
  yesterday_evening: 'Kemarin malam',
  two_days: '2 hari lalu',
  custom: 'Tahu jam pastinya',
}

export function getCookedTimeOptions(now) {
  const today = startOfDay(now)

  function jam(hariKe, pukul) {
    return today + hariKe * DAY + pukul * HOUR
  }

  const options = [
    { id: 'just_now', label: COOKED_TIME_LABELS.just_now, value: now - 0.5 * HOUR },
    { id: 'today_morning', label: COOKED_TIME_LABELS.today_morning, value: jam(0, 7) },
    { id: 'today_noon', label: COOKED_TIME_LABELS.today_noon, value: jam(0, 12) },
    { id: 'today_evening', label: COOKED_TIME_LABELS.today_evening, value: jam(0, 17) },
    { id: 'yesterday_noon', label: COOKED_TIME_LABELS.yesterday_noon, value: jam(-1, 12) },
    { id: 'yesterday_evening', label: COOKED_TIME_LABELS.yesterday_evening, value: jam(-1, 19) },
    { id: 'two_days', label: COOKED_TIME_LABELS.two_days, value: jam(-2, 12) },
  ]

  const hasil = []
  for (const option of options) {
    if (option.id === 'just_now' || option.value < now - HOUR) {
      hasil.push(option)
    }
  }
  return hasil
}

export const DURASI_OPTIONS = [
  { id: 'dur_1j', label: '≤ 1 jam', jam: 1 },
  { id: 'dur_3j', label: '1–3 jam', jam: 3 },
  { id: 'dur_6j', label: '3–6 jam', jam: 6 },
  { id: 'dur_12j', label: '6–12 jam', jam: 12 },
  { id: 'dur_1h', label: '12–24 jam', jam: 24 },
  { id: 'dur_3h', label: '1–3 hari', jam: 3 * 24 },
  { id: 'dur_7h', label: '3–7 hari', jam: 7 * 24 },
  { id: 'dur_2m', label: '1–2 minggu', jam: 14 * 24 },
  { id: 'dur_4m', label: '2–4 minggu', jam: 28 * 24 },
  { id: 'dur_1b', label: '≥ 1 bulan', jam: 30 * 24 },
]

export function isDurasiChoice(id) {
  return typeof id === 'string' && id.startsWith('dur_')
}

export function menitSejak(ms, now) {
  return Math.max(1, Math.round((now - ms) / MINUTE))
}

export function toLocalInputValue(ms) {
  const d = new Date(ms)
  function pad(n) {
    return String(n).padStart(2, '0')
  }
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

export function startOfMonth(ms) {
  const d = new Date(ms)
  d.setDate(1)
  d.setHours(0, 0, 0, 0)
  return d.getTime()
}
