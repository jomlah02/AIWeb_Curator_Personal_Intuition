export const QUICK_FOODS = [
  'Nasi',
  'Ayam goreng',
  'Sayur sop',
  'Opor / gulai',
  'Rendang',
  'Telur rebus',
  'Buah potong',
  'Roti',
  'Kue basah',
]

export const SUHU_OPTIONS = [
  { id: 'freezer', label: 'Freezer', desc: 'Beku, -18°C atau lebih dingin' },
  { id: 'dingin', label: 'Kulkas', desc: 'Rak dingin, 4°C atau lebih dingin' },
  { id: 'ruang', label: 'Suhu ruang', desc: 'Di meja atau lemari, tanpa pendingin' },
  { id: 'panas', label: 'Dijaga panas', desc: 'Di penghangat, 60°C atau lebih' },
]

export const TEMPAT_OPTIONS = [
  { id: 'tertutup', label: 'Tertutup', desc: 'Ada tutup atau dibungkus' },
  { id: 'terbuka', label: 'Terbuka', desc: 'Tanpa tutup atau bungkus' },
]

export const PRE_ROOM_OPTIONS = [
  { id: 'langsung', label: 'Kurang dari 30 menit', rentang: 'kurang dari 30 menit' },
  { id: 'under1', label: '30 menit – 1 jam', rentang: 'antara 30 menit hingga 1 jam' },
  { id: '1to2', label: '1–2 jam', rentang: 'antara 1 hingga 2 jam' },
  { id: '2to4', label: '2–4 jam', rentang: 'antara 2 hingga 4 jam' },
  { id: 'over4', label: 'Lebih dari 4 jam', rentang: 'lebih dari 4 jam' },
  { id: 'unknown', label: 'Tidak tahu', rentang: 'yang tidak diketahui lamanya' },
]

export const INDERA_LABELS = {
  penglihatan: 'Penglihatan',
  penciuman: 'Penciuman',
  tekstur: 'Tekstur',
}

export const HASIL_CEK_LABELS = {
  lolos: 'Masih dalam masa simpan',
  melewati_batas: 'Melewati masa simpan',
  tanpa_aturan: 'Masa simpan belum ada di referensi',
}

export const CEK_PATOGEN_LABELS = {
  lolos: 'Masih dalam batas patogen',
  melewati_batas: 'Batas patogen terlewati',
  tanpa_batas: 'Tidak ada batas patogen',
}

export const PRE_ROOM_DEFAULT = 'unknown'

export function isColdStorage(suhu) {
  return suhu === 'dingin' || suhu === 'freezer'
}

function cariId(daftar, id) {
  for (const item of daftar) {
    if (item.id === id) return item
  }
  return null
}

export function getSuhu(id) {
  return cariId(SUHU_OPTIONS, id)
}

export function getTempat(id) {
  return cariId(TEMPAT_OPTIONS, id)
}

export function getPreRoom(id) {
  return cariId(PRE_ROOM_OPTIONS, id)
}

export function labelOpsi(opsi, jenis, kode) {
  if (!opsi || !opsi[jenis]) return kode
  for (const item of opsi[jenis]) {
    if (item.kode === kode) return item.label
  }
  return kode
}
