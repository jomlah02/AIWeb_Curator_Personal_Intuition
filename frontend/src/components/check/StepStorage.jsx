import { useState } from 'react'
import { Box, Button, Collapse, Select, SimpleGrid, Text } from '@chakra-ui/react'
import { PRE_ROOM_DEFAULT, PRE_ROOM_OPTIONS, SUHU_OPTIONS, TEMPAT_OPTIONS, isColdStorage } from '../../constants/food'
import OptionCard from '../ui/OptionCard'
import StepHeader from './StepHeader'

function gulirKe(id) {
  setTimeout(() => {
    const elemen = document.getElementById(id)
    if (elemen) elemen.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }, 250)
}

function StepStorage({ answers, update, advance, next }) {
  const [error, setError] = useState('')
  const cold = isColdStorage(answers.suhu)
  const place = answers.suhu === 'freezer' ? 'freezer' : 'kulkas'

  const pilihSuhu = (suhu) => {
    setError('')
    let preRoom = null
    if (isColdStorage(suhu)) {
      preRoom = PRE_ROOM_DEFAULT
      if (suhu === answers.suhu && answers.preRoom) preRoom = answers.preRoom
    }
    update({ suhu, preRoom })
    gulirKe('pertanyaan-wadah')
  }

  const pilihTempat = (tempatSimpan) => {
    setError('')
    if (cold) {
      update({ tempatSimpan })
      gulirKe('pertanyaan-sebelum-dingin')
      return
    }
    advance({ tempatSimpan })
  }

  const pilihPreRoom = (nilai) => {
    setError('')
    if (nilai === PRE_ROOM_DEFAULT) {
      update({ preRoom: nilai })
      return
    }
    advance({ preRoom: nilai })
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
    if (cold && !answers.preRoom) {
      setError(`Pilih berapa lama makanan sempat di luar sebelum masuk ${place}.`)
      return
    }
    next()
  }

  let nilaiPreRoom = PRE_ROOM_DEFAULT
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
        <Box id="pertanyaan-wadah" mt={6} pt={5} borderTop="1.5px dashed" borderColor="border.soft">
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
        <Box id="pertanyaan-sebelum-dingin" mt={6} pt={5} borderTop="1.5px dashed" borderColor="border.soft">
          <Text as="label" htmlFor="pre-room" fontFamily="heading" fontSize="xl" fontWeight={600} display="block" mb={1}>
            Sebelum masuk {place}, sempat di luar berapa lama?
          </Text>
          <Text fontSize="sm" color="fg.muted" mb={4}>
            Wajib dipilih. Kalau tidak ingat, biarkan "Tidak tahu".
          </Text>
          <Select id="pre-room" size="lg" value={nilaiPreRoom} onChange={(e) => pilihPreRoom(e.target.value)}>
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
