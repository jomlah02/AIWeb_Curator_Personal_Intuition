import { useState } from 'react'
import { Box, Button, Collapse, Input, SimpleGrid, Text, VStack } from '@chakra-ui/react'
import { formatAgo, getCookedTimeOptions, HOUR, toLocalInputValue } from '../../lib/time'
import Chip from '../ui/Chip'
import OptionCard from '../ui/OptionCard'
import StepHeader from './StepHeader'

const MAX_AGE_HOURS = 24 * 120

function keteranganWaktu(option, now) {
  if (option.id === 'just_now') return '≤ 30 menit lalu'
  return formatAgo(option.value, now)
}

function StepTime({ answers, update, advance, next, now }) {
  const [showCustom, setShowCustom] = useState(answers.cookedChoice === 'custom')
  const [error, setError] = useState('')
  const options = getCookedTimeOptions(now)

  const handleCustomChange = (value) => {
    setError('')
    const ms = new Date(value).getTime()
    if (!Number.isFinite(ms)) return
    update({ cookedAt: ms, cookedChoice: 'custom' })
  }

  const bukaTutupCustom = () => {
    setError('')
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
    if (ms > now) {
      setError('Waktunya belum terjadi. Cek lagi tanggalnya.')
      return
    }
    if ((now - ms) / HOUR > MAX_AGE_HOURS) {
      setError('Waktu simpan lebih dari 4 bulan tidak bisa dinilai di sini.')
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
            sub={keteranganWaktu(option, now)}
            selected={answers.cookedChoice === option.id}
            onClick={() => {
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
