import { useEffect, useState } from 'react'
import { api, aturSaatTidakLogin, punyaToken, simpanToken } from '../lib/api'

export function useAuth() {
  const [user, setUser] = useState(null)
  const [memuat, setMemuat] = useState(punyaToken())

  useEffect(() => {
    aturSaatTidakLogin(() => setUser(null))
    if (!punyaToken()) return undefined

    let aktif = true
    api
      .saya()
      .then((respon) => {
        if (aktif) setUser(respon.data.user)
      })
      .catch(() => {
        if (aktif) setUser(null)
      })
      .finally(() => {
        if (aktif) setMemuat(false)
      })

    return () => {
      aktif = false
    }
  }, [])

  const masuk = async (email, password) => {
    const respon = await api.login({ email, password })
    simpanToken(respon.data.token)
    setUser(respon.data.user)
  }

  const daftar = async (data) => {
    const respon = await api.register(data)
    simpanToken(respon.data.token)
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
