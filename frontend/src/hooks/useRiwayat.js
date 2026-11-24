import { useEffect, useState } from 'react'
import { api } from '../lib/api'

export function useRiwayat() {
  const [items, setItems] = useState([])
  const [memuat, setMemuat] = useState(true)
  const [galat, setGalat] = useState('')

  const muatUlang = async () => {
    setMemuat(true)
    setGalat('')
    try {
      const respon = await api.daftarHasil()
      setItems(respon.data.hasil)
    } catch (error) {
      setGalat(error.message)
    }
    setMemuat(false)
  }

  useEffect(() => {
    let aktif = true

    async function muatAwal() {
      try {
        const respon = await api.daftarHasil()
        if (aktif) setItems(respon.data.hasil)
      } catch (error) {
        if (aktif) setGalat(error.message)
      }
      if (aktif) setMemuat(false)
    }

    muatAwal()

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
    const sisa = items.filter((satu) => satu.id !== item.id)
    setItems(sisa)
  }

  const aturPengingat = async (id, waktuIso) => {
    const respon = await api.aturPengingat(id, waktuIso)
    const baru = items.map((satu) => {
      if (satu.id === id) {
        return { ...satu, ingatkan_pada: respon.data.ingatkan_pada }
      }
      return satu
    })
    setItems(baru)
  }

  return { items, memuat, galat, muatUlang, hapus, aturPengingat }
}
