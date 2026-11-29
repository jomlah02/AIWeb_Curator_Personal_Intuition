export const DISCLAIMER = 'Ini estimasi, bukan vonis keamanan dan bukan pengganti uji laboratorium.'

export const ESTIMASI = {
  tidak_layak_dimakan: { status: 'danger', stempel: 'Tidak layak dimakan' },
  perlu_waspada: { status: 'caution', stempel: 'Perlu waspada' },
  tidak_ditemukan_tanda_basi: { status: 'info', stempel: 'Tidak ditemukan tanda basi' },
  melewati_batas_waktu_simpan: { status: 'danger', stempel: 'Melewati batas waktu simpan' },
  tidak_disarankan_dimakan: { status: 'danger', stempel: 'Tidak disarankan dimakan' },
  tidak_ditemukan_tanda_bahaya: { status: 'info', stempel: 'Tidak ditemukan tanda bahaya' },
}

export function getEstimasi(kode) {
  return ESTIMASI[kode] || { status: 'info', stempel: 'Perlu info' }
}
