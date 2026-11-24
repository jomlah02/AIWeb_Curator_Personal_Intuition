const API_URL = (import.meta.env.VITE_API_URL || 'http://localhost:8000/api').replace(/\/$/, '')
const KUNCI_TOKEN = 'cupi_token'
const KUNCI_USER = 'cupi_user'

function bacaTokenTersimpan() {
  try {
    return sessionStorage.getItem(KUNCI_TOKEN)
  } catch {
    return null
  }
}

let token = bacaTokenTersimpan()
let saatTidakLogin = null

export class ApiError extends Error {
  constructor(pesan, httpStatus, kode, data) {
    super(pesan)
    this.httpStatus = httpStatus
    this.kode = kode || 'galat'
    this.data = data || {}
  }
}

export function simpanToken(nilai) {
  token = nilai
  try {
    if (nilai) {
      sessionStorage.setItem(KUNCI_TOKEN, nilai)
    } else {
      sessionStorage.removeItem(KUNCI_TOKEN)
      sessionStorage.removeItem(KUNCI_USER)
    }
    return true
  } catch {
    return false
  }
}

export function simpanUser(user) {
  try {
    if (user) {
      sessionStorage.setItem(KUNCI_USER, JSON.stringify(user))
    } else {
      sessionStorage.removeItem(KUNCI_USER)
    }
  } catch {
    return
  }
}

export function bacaUserTersimpan() {
  if (!token) return null
  try {
    const teks = sessionStorage.getItem(KUNCI_USER)
    if (!teks) return null
    return JSON.parse(teks)
  } catch {
    return null
  }
}

export function punyaToken() {
  return Boolean(token)
}

export function aturSaatTidakLogin(fungsi) {
  saatTidakLogin = fungsi
}

async function kirim(path, { method = 'GET', json, formData } = {}) {
  const headers = { Accept: 'application/json' }
  if (token) headers.Authorization = `Bearer ${token}`

  let body
  if (formData) body = formData
  if (json !== undefined) {
    headers['Content-Type'] = 'application/json'
    body = JSON.stringify(json)
  }

  let response
  try {
    response = await fetch(`${API_URL}${path}`, { method, headers, body })
  } catch {
    throw new ApiError('Tidak bisa terhubung ke server. Periksa koneksi internetmu lalu coba lagi.', 0, 'koneksi_gagal')
  }

  const teks = await response.text()
  let isi
  try {
    isi = teks ? JSON.parse(teks) : null
  } catch {
    isi = null
  }

  if (response.status === 401 && token) {
    simpanToken(null)
    if (saatTidakLogin) saatTidakLogin()
  }

  if (!response.ok) {
    const pesan = isi && isi.pesan ? isi.pesan : `Permintaan gagal (${response.status}). Coba lagi sebentar.`
    throw new ApiError(pesan, response.status, isi && isi.status, isi && isi.data)
  }

  return isi || { status: 'berhasil', pesan: '', data: {} }
}

export const api = {
  register: (data) => kirim('/register', { method: 'POST', json: data }),
  login: (data) => kirim('/login', { method: 'POST', json: data }),
  lupaPassword: (email) => kirim('/lupa-password', { method: 'POST', json: { email } }),
  resetPassword: (data) => kirim('/reset-password', { method: 'POST', json: data }),
  logout: () => kirim('/logout', { method: 'POST' }),
  saya: () => kirim('/user'),
  opsi: () => kirim('/opsi'),
  sesiAktif: () => kirim('/sesi'),
  buatSesi: (formData) => kirim('/sesi', { method: 'POST', formData }),
  sesi: (id) => kirim(`/sesi/${id}`),
  analisa: (id) => kirim(`/sesi/${id}/analisa`, { method: 'POST' }),
  koreksiIdentitas: (id, namaMakanan) =>
    kirim(`/sesi/${id}/koreksi-identitas`, { method: 'POST', json: { nama_makanan: namaMakanan } }),
  konfirmasi: (id, komponen) => kirim(`/sesi/${id}/konfirmasi`, { method: 'POST', json: { komponen } }),
  keputusan: (id, pilihan) => kirim(`/sesi/${id}/keputusan`, { method: 'POST', json: { pilihan } }),
  jawaban: (id, jawaban) => kirim(`/sesi/${id}/jawaban`, { method: 'POST', json: { jawaban } }),
  hapusSesi: (id, hapusHasil) =>
    kirim(`/sesi/${id}?hapus_hasil=${hapusHasil ? 'true' : 'false'}`, { method: 'DELETE' }),
  daftarHasil: () => kirim('/hasil'),
  hasil: (id) => kirim(`/hasil/${id}`),
  aturPengingat: (id, waktu) => kirim(`/hasil/${id}/pengingat`, { method: 'PATCH', json: { ingatkan_pada: waktu } }),
  hapusHasil: (id) => kirim(`/hasil/${id}`, { method: 'DELETE' }),
}
