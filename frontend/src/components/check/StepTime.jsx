import { useEffect, useRef, useState } from 'react'
import { Box, Button, Collapse, Input, SimpleGrid, Text, VStack } from '@chakra-ui/react'
import {
  DURASI_OPTIONS,
  formatAgo,
  formatDuration,
  getCookedTimeOptions,
  HOUR,
  isDurasiChoice,
  toLocalInputValue,
} from '../../lib/time'
import Chip from '../ui/Chip'
import OptionCard from '../ui/OptionCard'
import StepHeader from './StepHeader'

const MAX_AGE_HOURS = 24 * 120

function keteranganWaktu(option, now) {
  if (option.id === 'just_now') return '≤ 30 menit lalu'
  return formatAgo(option.value, now)
}

const MODE_OPTIONS = [
  { id: 'keterangan', label: 'Keterangan waktu' },
  { id: 'jam', label: 'Berapa jam lalu' },
]

function susunPilihan(mode, now) {
  if (mode === 'jam') {
    return DURASI_OPTIONS.map((option) => ({
      id: option.id,
      label: option.label,
      sub: `dihitung ${formatDuration(option.jam)}`,
      value: now - option.jam * HOUR,
    }))
  }
  return getCookedTimeOptions(now).map((option) => ({ ...option, sub: keteranganWaktu(option, now) }))
}

function cekWaktuPasti(ms, now) {
  if (ms > now) return 'Waktunya belum terjadi. Cek lagi tanggalnya.'
  if ((now - ms) / HOUR > MAX_AGE_HOURS) return 'Waktu simpan lebih dari 4 bulan tidak bisa dinilai di sini.'
  return ''
}

function StepTime({ answers, update, advance, next, now }) {
  const [showCustom, setShowCustom] = useState(answers.cookedChoice === 'custom')
  const [error, setError] = useState('')
  const [mode, setMode] = useState(isDurasiChoice(answers.cookedChoice) ? 'jam' : 'keterangan')
  const timerLanjut = useRef(null)
  const options = susunPilihan(mode, now)

  const gantiMode = (modeBaru) => {
    if (modeBaru === mode) return
    setError('')
    setMode(modeBaru)
    const pilihan = answers.cookedChoice
    if (pilihan && pilihan !== 'custom' && isDurasiChoice(pilihan) !== (modeBaru === 'jam')) {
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

      <Text textStyle="mono" color="fg.muted" mb={2}>
        Pilih berdasarkan
      </Text>
      <SimpleGrid columns={2} spacing={2} mb={5}>
        {MODE_OPTIONS.map((option) => (
          <Chip key={option.id} selected={mode === option.id} onClick={() => gantiMode(option.id)} py={2.5}>
            {option.label}
          </Chip>
        ))}
      </SimpleGrid>

      <SimpleGrid columns={2} spacing={2}>
        {options.map((option) => (
          <Chip
            key={option.id}
            sub={option.sub}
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
