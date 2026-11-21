import { useCallback, useEffect, useState } from 'react'
import { api } from '../lib/api'

export function useRiwayat() {
  const [items, setItems] = useState([])
  const [memuat, setMemuat] = useState(true)
  const [galat, setGalat] = useState('')

  const muatUlang = useCallback(async () => {
    setMemuat(true)
    setGalat('')
    try {
      const respon = await api.daftarHasil()
      setItems(respon.data.hasil)
    } catch (error) {
      setGalat(error.message)
    } finally {
      setMemuat(false)
    }
  }, [])

  useEffect(() => {
    let aktif = true
    api
      .daftarHasil()
      .then((respon) => {
        if (aktif) setItems(respon.data.hasil)
      })
      .catch((error) => {
        if (aktif) setGalat(error.message)
      })
      .finally(() => {
        if (aktif) setMemuat(false)
      })
    return () => {
      aktif = false
    }
  }, [])

  const hapus = async (item) => {
    if (item.sesi_id) {
      await api.hapusSesi(item.sesi_id, true)
    } else {
      await api.hapusHasil(item.id)
    }
    setItems((prev) => prev.filter((x) => x.id !== item.id))
  }

  const aturPengingat = async (id, waktuIso) => {
    const respon = await api.aturPengingat(id, waktuIso)
    setItems((prev) =>
      prev.map((x) => (x.id === id ? { ...x, ingatkan_pada: respon.data.ingatkan_pada } : x))
    )
  }

  return { items, memuat, galat, muatUlang, hapus, aturPengingat }
}
