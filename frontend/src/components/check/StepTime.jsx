import { useEffect, useRef, useState } from 'react'
import { Box, Button, Collapse, Input, SimpleGrid, Text, VStack } from '@chakra-ui/react'
import { DURASI_PANJANG, DURASI_PENDEK, HOUR, isDurasiPanjang, toLocalInputValue } from '../../lib/time'
import Chip from '../ui/Chip'
import OptionCard from '../ui/OptionCard'
import StepHeader from './StepHeader'

const MAX_AGE_HOURS = 24 * 120

const MODE_OPTIONS = [
  { id: 'pendek', label: 'Jangka pendek' },
  { id: 'panjang', label: 'Jangka panjang' },
]

function susunPilihan(mode, now) {
  let daftar = DURASI_PENDEK
  if (mode === 'panjang') daftar = DURASI_PANJANG
  return daftar.map((option) => ({
    id: option.id,
    label: option.label,
    value: now - option.jam * HOUR,
  }))
}

function cekWaktuPasti(ms, now) {
  if (ms > now) return 'Waktunya belum terjadi. Cek lagi tanggalnya.'
  if ((now - ms) / HOUR > MAX_AGE_HOURS) return 'Waktu simpan lebih dari 4 bulan tidak bisa dinilai di sini.'
  return ''
}

function StepTime({ answers, update, advance, next, now }) {
  const [showCustom, setShowCustom] = useState(answers.cookedChoice === 'custom')
  const [error, setError] = useState('')
  const [mode, setMode] = useState(isDurasiPanjang(answers.cookedChoice) ? 'panjang' : 'pendek')
  const timerLanjut = useRef(null)
  const options = susunPilihan(mode, now)
  const modeLain = MODE_OPTIONS.find((option) => option.id !== mode)

  const gantiMode = (modeBaru) => {
    if (modeBaru === mode) return
    setError('')
    setMode(modeBaru)
    const pilihan = answers.cookedChoice
    if (pilihan && pilihan !== 'custom' && isDurasiPanjang(pilihan) !== (modeBaru === 'panjang')) {
      update({ cookedAt: null, cookedChoice: null })
    }
  }

  useEffect(() => () => clearTimeout(timerLanjut.current), [])

  const handleCustomChange = (value) => {
    setError('')
    clearTimeout(timerLanjut.current)
    const ms = new Date(value).getTime()
    if (!Number.isFinite(ms)) return
    update({ cookedAt: ms, cookedChoice: 'custom' })
    if (cekWaktuPasti(ms, Date.now())) return
    timerLanjut.current = setTimeout(() => advance(), 1200)
  }

  const bukaTutupCustom = () => {
    setError('')
    clearTimeout(timerLanjut.current)
    setShowCustom(!showCustom)
  }

  const lanjut = () => {
    if (!showCustom) {
      if (answers.cookedChoice === null || answers.cookedChoice === 'custom') {
        setError('Pilih kapan makanan dimasak atau dibeli dulu.')
        return
      }
      next()
      return
    }

    const ms = answers.cookedAt
    if (answers.cookedChoice !== 'custom' || !Number.isFinite(ms)) {
      setError('Pilih tanggal dan jamnya dulu.')
      return
    }
    const pesan = cekWaktuPasti(ms, now)
    if (pesan) {
      setError(pesan)
      return
    }
    next()
  }

  return (
    <Box>
      <StepHeader
        title="Kapan dimasak atau dibeli?"
        subtitle="Kira-kira saja. Kalau tidak tahu pasti, pilih perkiraan yang paling lama."
      />

      <SimpleGrid columns={2} spacing={2}>
        {options.map((option) => (
          <Chip
            key={option.id}
            selected={answers.cookedChoice === option.id}
            onClick={() => {
              clearTimeout(timerLanjut.current)
              setShowCustom(false)
              setError('')
              advance({ cookedAt: option.value, cookedChoice: option.id })
            }}
            py={3}
          >
            {option.label}
          </Chip>
        ))}
        <Chip
          py={3}
          borderStyle="dashed"
          color="fg.muted"
          textAlign={mode === 'pendek' ? 'right' : 'left'}
          onClick={() => gantiMode(modeLain.id)}
          aria-label={`Ganti ke pilihan ${modeLain.label.toLowerCase()}`}
        >
          {mode === 'pendek' ? 'Lebih lama →' : '← Lebih baru'}
        </Chip>
      </SimpleGrid>

      <VStack align="stretch" spacing={2} mt={5}>
        <OptionCard
          title="Tahu jam pastinya"
          description="Pilih tanggal dan jam"
          selected={showCustom}
          onClick={bukaTutupCustom}
        />
        <Collapse in={showCustom} animateOpacity>
          <Box pt={1} pb={2}>
            <Input
              type="datetime-local"
              size="lg"
              fontFamily="mono"
              max={toLocalInputValue(now)}
              value={
                answers.cookedChoice === 'custom' && answers.cookedAt
                  ? toLocalInputValue(answers.cookedAt)
                  : ''
              }
              onChange={(e) => handleCustomChange(e.target.value)}
              aria-label="Tanggal dan jam dimasak"
            />
          </Box>
        </Collapse>
      </VStack>

      {error && (
        <Text fontSize="sm" color="status.danger" mt={4}>
          {error}
        </Text>
      )}

      <Button variant="primary" size="lg" w="100%" mt={8} onClick={lanjut}>
        Lanjut →
      </Button>
    </Box>
  )
}

export default StepTime
