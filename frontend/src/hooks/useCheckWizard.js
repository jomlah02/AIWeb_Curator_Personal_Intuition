import { useEffect, useState } from 'react'
import { getPreRoom, isColdStorage } from '../constants/food'
import { ApiError, api } from '../lib/api'
import { COOKED_TIME_LABELS, DURASI_OPTIONS, menitSejak } from '../lib/time'

export const CHECK_STEPS = ['food', 'storage', 'time', 'extras']
export const TAHAP = ['food', 'storage', 'time', 'extras', 'identitas', 'pertanyaan']

const EMPTY_ANSWERS = {
  photoFile: null,
  imagePreview: null,
  foodName: '',
  suhu: null,
  tempatSimpan: null,
  preRoom: null,
  cookedChoice: null,
  cookedAt: null,
  notes: '',
  tempatDetail: '',
  suhuAngka: '',
}

export function isStepAnswered(step, answers) {
  if (step === 'food') return Boolean(answers.photoFile) || answers.foodName.trim().length >= 2
  if (step === 'storage') return Boolean(answers.suhu && answers.tempatSimpan)
  if (step === 'time') return answers.cookedChoice !== null && Number.isFinite(answers.cookedAt)
  return false
}

function susunDetail(answers) {
  const bagian = []
  const durasi = DURASI_OPTIONS.find((option) => option.id === answers.cookedChoice)
  let rentang = COOKED_TIME_LABELS[answers.cookedChoice]
  if (durasi) rentang = durasi.label
  if (rentang && answers.cookedChoice !== 'custom') {
    bagian.push(
      `Lama simpan hanya perkiraan rentang "${rentang.toLowerCase()}", bukan angka pasti. Angka lama disimpan memakai batas paling lama dari rentang itu.`,
    )
  }
  if (answers.notes.trim()) bagian.push(answers.notes.trim())
  if (isColdStorage(answers.suhu) && answers.preRoom) {
    const pre = getPreRoom(answers.preRoom)
    const tempat = answers.suhu === 'freezer' ? 'freezer' : 'kulkas'
    bagian.push(`Sebelum masuk ${tempat}, sempat di suhu ruang: ${pre.label.toLowerCase()}.`)
  }
  return bagian.join(' ')
}

function buatFormData(answers, now, panasTerjaga) {
  const data = new FormData()
  if (answers.photoFile) {
    data.append('foto', answers.photoFile, answers.photoFile.name || 'makanan.jpg')
    data.append('setuju_kirim_foto_ke_ai', '1')
  }
  if (answers.foodName.trim()) data.append('nama_makanan', answers.foodName.trim())
  data.append('waktu_menit', String(menitSejak(answers.cookedAt, now)))
  data.append('tempat_simpan', answers.tempatSimpan)
  data.append('suhu', answers.suhu)

  const suhuAngka = Number(answers.suhuAngka)
  if (answers.suhuAngka !== '' && Number.isFinite(suhuAngka)) {
    data.append('suhu_angka', String(suhuAngka))
  }

  if (answers.tempatDetail.trim()) data.append('tempat_detail', answers.tempatDetail.trim().slice(0, 500))

  const detail = susunDetail(answers)
  if (detail) data.append('detail_tambahan', detail.slice(0, 1000))

  if (panasTerjaga !== null) data.append('panas_terus_terjaga', panasTerjaga ? '1' : '0')

  return data
}

function bacaRespon(respon) {
  const status = respon.status
  const data = { ...(respon.data || {}), pesan: respon.pesan }

  if (status === 'tidak_ada_sesi') return { phase: 'form', sesiId: null, data: null }
  if (status === 'sesi_dibuat' || status === 'menunggu_analisa') {
    return { phase: 'analisa', sesiId: data.sesi_id, data }
  }
  if (status === 'konfirmasi_identitas') return { phase: 'identitas', sesiId: data.sesi_id, data }
  if (status === 'pertanyaan') return { phase: 'pertanyaan', sesiId: data.sesi_id, data }
  if (status === 'selesai') return { phase: 'hasil', sesiId: null, data, selesai: true }
  if (status === 'tidak_bisa_dinilai') return { aiGagal: data }
  return null
}

function tahapDariFase(phase, step) {
  if (phase === 'form') return step
  if (phase === 'analisa' || phase === 'identitas') return 4
  return 5
}

export function useCheckWizard({ onSelesai }) {
  const [answers, setAnswers] = useState(EMPTY_ANSWERS)
  const [step, setStep] = useState(0)
  const [phase, setPhase] = useState('memuat')
  const [sesiId, setSesiId] = useState(null)
  const [data, setData] = useState(null)
  const [opsi, setOpsi] = useState(null)
  const [sibuk, setSibuk] = useState(false)
  const [galat, setGalat] = useState('')
  const [aiGagal, setAiGagal] = useState(null)
  const [tanyaPanas, setTanyaPanas] = useState(false)
  const [info, setInfo] = useState('')
  const terapkan = (respon) => {
    const hasil = bacaRespon(respon)
    if (!hasil) return
    if (hasil.aiGagal) {
      setAiGagal(hasil.aiGagal)
      return
    }
    setAiGagal(null)
    setPhase(hasil.phase)
    setSesiId(hasil.sesiId)
    setData(hasil.data)
    if (hasil.resetForm) {
      setAnswers(EMPTY_ANSWERS)
      setStep(0)
    }
    if (hasil.info) setInfo(hasil.info)
    if (hasil.selesai && onSelesai) onSelesai()
    window.scrollTo({ top: 0 })
  }

  useEffect(() => {
    let aktif = true

    async function muatAwal() {
      try {
        const permintaanOpsi = api.opsi()
        const permintaanSesi = api.sesiAktif()
        const responOpsi = await permintaanOpsi
        const responSesi = await permintaanSesi
        if (!aktif) return

        setOpsi(responOpsi.data)

        const hasil = bacaRespon(responSesi)
        if (hasil && hasil.phase) {
          setPhase(hasil.phase)
          setSesiId(hasil.sesiId)
          setData(hasil.data)
        } else {
          setPhase('form')
        }
      } catch (error) {
        if (!aktif) return
        setGalat(error.message)
        setPhase('form')
      }
    }

    muatAwal()

    return () => {
      aktif = false
    }
  }, [])

  const update = (patch) => setAnswers((prev) => ({ ...prev, ...patch }))

  const goTo = (index) => {
    setPhase('form')
    setStep(index)
    window.scrollTo({ top: 0 })
  }
  const next = () => goTo(Math.min(step + 1, CHECK_STEPS.length - 1))
  const back = () => goTo(Math.max(step - 1, 0))

  const advance = (patch) => {
    if (patch) update(patch)
    setTimeout(() => {
      setStep((s) => Math.min(s + 1, CHECK_STEPS.length - 1))
      window.scrollTo({ top: 0 })
    }, 180)
  }

  const reset = () => {
    setAnswers(EMPTY_ANSWERS)
    setStep(0)
    setPhase('form')
    setSesiId(null)
    setData(null)
    setGalat('')
    setAiGagal(null)
    setInfo('')
    setTanyaPanas(false)
  }

  const jalankan = async (aksi) => {
    if (sibuk) return
    setSibuk(true)
    setGalat('')
    setInfo('')
    try {
      await aksi()
    } catch (error) {
      if (error instanceof ApiError && error.httpStatus === 404 && sesiId) {
        reset()
        setGalat('Sesi ini sudah tidak ada. Silakan mulai cek baru.')
      } else {
        setGalat(error.message)
      }
    } finally {
      setSibuk(false)
    }
  }

  const kirimInput = (panasTerjaga = null) =>
    jalankan(async () => {
      let respon
      try {
        respon = await api.buatSesi(buatFormData(answers, Date.now(), panasTerjaga))
      } catch (error) {
        if (error instanceof ApiError && error.kode === 'butuh_konfirmasi_panas') {
          setTanyaPanas(true)
          return
        }
        throw error
      }
      terapkan(respon)
      terapkan(await api.analisa(respon.data.sesi_id))
    })

  const jawabPanas = (terjaga) => {
    setTanyaPanas(false)
    kirimInput(terjaga)
  }

  const mulaiAnalisa = () => jalankan(async () => terapkan(await api.analisa(sesiId)))
  const koreksi = (nama) => jalankan(async () => terapkan(await api.koreksiIdentitas(sesiId, nama)))
  const konfirmasi = (komponen) => jalankan(async () => terapkan(await api.konfirmasi(sesiId, komponen)))
  const kirimJawaban = (jawaban) => jalankan(async () => terapkan(await api.jawaban(sesiId, jawaban)))

  const batalkanSesi = () =>
    jalankan(async () => {
      if (sesiId) await api.hapusSesi(sesiId, false)
      reset()
    })

  const sedangBerjalan = phase === 'analisa' || phase === 'identitas' || phase === 'pertanyaan'
  const hasProgress = sedangBerjalan || (phase === 'form' && (Boolean(answers.photoFile) || Boolean(answers.foodName.trim()) || step > 0))

  return {
    answers,
    step,
    phase,
    stepName: CHECK_STEPS[step],
    tahapAktif: tahapDariFase(phase, step),
    data,
    opsi,
    sibuk,
    galat,
    aiGagal,
    info,
    tanyaPanas,
    sesiId,
    isForm: phase === 'form',
    isResult: phase === 'hasil',
    sedangBerjalan,
    hasProgress,
    update,
    goTo,
    next,
    back,
    advance,
    reset,
    kirimInput,
    jawabPanas,
    batalTanyaPanas: () => setTanyaPanas(false),
    mulaiAnalisa,
    koreksi,
    konfirmasi,
    kirimJawaban,
    batalkanSesi,
  }
}
