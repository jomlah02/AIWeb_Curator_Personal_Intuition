import { MINUTE } from './time'

export function batasWaktu(item) {
  if (item.batas_simpan_pada) return new Date(item.batas_simpan_pada).getTime()
  const sisa = item.estimasi_sisa_umur
  if (!sisa || sisa.menit === null || sisa.menit === 0) return null
  return new Date(item.dinilai_pada).getTime() + sisa.menit * MINUTE
}

export function waktuMasak(hasil) {
  return new Date(hasil.dinilai_pada).getTime() - hasil.input.waktu_menit * MINUTE
}

export function batasKomponen(hasil, menit) {
  if (menit === null || menit === undefined) return null
  return waktuMasak(hasil) + menit * MINUTE
}

export function alasanTanpaBatas(item) {
  if (item.estimasi && item.estimasi.kode === 'tidak_layak_dimakan') {
    return 'Masa simpan tidak dihitung karena ada tanda basi atau tempat simpannya tidak lazim.'
  }
  return 'Belum ada referensi masa simpan untuk bahan dan cara simpan ini.'
}
