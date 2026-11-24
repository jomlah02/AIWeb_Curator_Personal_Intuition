import { useState } from 'react'
import { Box, Button, Collapse, Select, SimpleGrid, Text } from '@chakra-ui/react'
import { PRE_ROOM_OPTIONS, SUHU_OPTIONS, TEMPAT_OPTIONS, isColdStorage } from '../../constants/food'
import OptionCard from '../ui/OptionCard'
import StepHeader from './StepHeader'

function StepStorage({ answers, update, advance, next }) {
  const [error, setError] = useState('')
  const cold = isColdStorage(answers.suhu)
  const place = answers.suhu === 'freezer' ? 'freezer' : 'kulkas'

  const pilihSuhu = (suhu) => {
    setError('')
    let preRoom = null
    if (suhu === answers.suhu) preRoom = answers.preRoom
    update({ suhu, preRoom })
  }

  const pilihTempat = (tempatSimpan) => {
    setError('')
    if (cold) {
      update({ tempatSimpan })
      return
    }
    advance({ tempatSimpan })
  }

  const pilihPreRoom = (nilai) => {
    let preRoom = null
    if (nilai !== '') preRoom = nilai
    update({ preRoom })
  }

  const lanjut = () => {
    if (!answers.suhu) {
      setError('Pilih tempat penyimpanannya dulu.')
      return
    }
    if (!answers.tempatSimpan) {
      setError('Pilih wadahnya tertutup atau terbuka.')
      return
    }
    next()
  }

  let nilaiPreRoom = ''
  if (answers.preRoom) nilaiPreRoom = answers.preRoom

  return (
    <Box>
      <StepHeader title="Disimpan di mana?" subtitle="Pilih suhu tempat makanan disimpan sejak dimasak atau dibeli." />

      <SimpleGrid columns={{ base: 1, sm: 2 }} spacing={2}>
        {SUHU_OPTIONS.map((option) => (
          <OptionCard
            key={option.id}
            title={option.label}
            description={option.desc}
            selected={answers.suhu === option.id}
            onClick={() => pilihSuhu(option.id)}
          />
        ))}
      </SimpleGrid>

      <Collapse in={Boolean(answers.suhu)} animateOpacity>
        <Box mt={6} pt={5} borderTop="1.5px dashed" borderColor="border.soft">
          <Text fontFamily="heading" fontSize="xl" fontWeight={600} mb={4}>
            Wadahnya tertutup atau terbuka?
          </Text>
          <SimpleGrid columns={2} spacing={2}>
            {TEMPAT_OPTIONS.map((option) => (
              <OptionCard
                key={option.id}
                title={option.label}
                description={option.desc}
                selected={answers.tempatSimpan === option.id}
                onClick={() => pilihTempat(option.id)}
              />
            ))}
          </SimpleGrid>
        </Box>
      </Collapse>

      <Collapse in={cold && Boolean(answers.tempatSimpan)} animateOpacity>
        <Box mt={6} pt={5} borderTop="1.5px dashed" borderColor="border.soft">
          <Text as="label" htmlFor="pre-room" fontFamily="heading" fontSize="xl" fontWeight={600} display="block" mb={1}>
            Sebelum masuk {place}, sempat di luar berapa lama?
          </Text>
          <Text fontSize="sm" color="fg.muted" mb={4}>
            Opsional. Membantu AI memahami riwayat penyimpanan.
          </Text>
          <Select id="pre-room" size="lg" value={nilaiPreRoom} onChange={(e) => pilihPreRoom(e.target.value)}>
            <option value="">Tidak diisi</option>
            {PRE_ROOM_OPTIONS.map((option) => (
              <option key={option.id} value={option.id}>
                {option.label}
              </option>
            ))}
          </Select>
        </Box>
      </Collapse>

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

export default StepStorage
