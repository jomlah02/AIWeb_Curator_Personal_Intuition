import { useEffect, useState } from 'react'
import { api, aturSaatTidakLogin, bacaUserTersimpan, punyaToken, simpanToken, simpanUser } from '../lib/api'

export function useAuth() {
  const userAwal = bacaUserTersimpan()
  const [user, setUser] = useState(userAwal)
  const [memuat, setMemuat] = useState(punyaToken() && userAwal === null)

  useEffect(() => {
    aturSaatTidakLogin(() => setUser(null))
    if (!punyaToken()) return undefined

    let aktif = true

    async function cekToken() {
      try {
        const respon = await api.saya()
        if (!aktif) return
        simpanUser(respon.data.user)
        setUser(respon.data.user)
      } catch {
        if (!aktif) return
        if (bacaUserTersimpan() === null) setUser(null)
      }
      if (aktif) setMemuat(false)
    }

    cekToken()

    return () => {
      aktif = false
    }
  }, [])

  const masuk = async (email, password) => {
    const respon = await api.login({ email, password })
    simpanToken(respon.data.token)
    simpanUser(respon.data.user)
    setUser(respon.data.user)
  }

  const daftar = async (data) => {
    const respon = await api.register(data)
    simpanToken(respon.data.token)
    simpanUser(respon.data.user)
    setUser(respon.data.user)
  }

  const keluar = async () => {
    try {
      await api.logout()
    } catch {
      simpanToken(null)
    }
    simpanToken(null)
    setUser(null)
  }

  return { user, memuat, masuk, daftar, keluar }
}
