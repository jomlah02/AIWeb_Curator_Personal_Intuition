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

export const DURASI_PENDEK = [
  { id: 'dur_1j', label: '≤ 1 jam', jam: 1 },
  { id: 'dur_3j', label: '1–3 jam', jam: 3 },
  { id: 'dur_6j', label: '3–6 jam', jam: 6 },
  { id: 'dur_12j', label: '6–12 jam', jam: 12 },
  { id: 'dur_1h', label: '12–24 jam', jam: 24 },
]

export const DURASI_PANJANG = [
  { id: 'dur_3h', label: '1–3 hari', jam: 3 * 24 },
  { id: 'dur_7h', label: '3–7 hari', jam: 7 * 24 },
  { id: 'dur_2m', label: '1–2 minggu', jam: 14 * 24 },
  { id: 'dur_4m', label: '2–4 minggu', jam: 28 * 24 },
  { id: 'dur_1b', label: '≥ 1 bulan', jam: 30 * 24 },
]

export function getDurasi(id) {
  for (const option of [...DURASI_PENDEK, ...DURASI_PANJANG]) {
    if (option.id === id) return option
  }
  return null
}

export function getDurasiDariMenit(menit) {
  for (const option of [...DURASI_PENDEK, ...DURASI_PANJANG]) {
    if (option.jam * 60 === menit) return option
  }
  return null
}

export function isDurasiPanjang(id) {
  return DURASI_PANJANG.some((option) => option.id === id)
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
