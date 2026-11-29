import { MINUTE } from './time'

export function batasWaktu(item) {
  const sisa = item.estimasi_sisa_umur
  if (!sisa || sisa.menit === null || sisa.menit === 0) return null
  return new Date(item.dinilai_pada).getTime() + sisa.menit * MINUTE
}
