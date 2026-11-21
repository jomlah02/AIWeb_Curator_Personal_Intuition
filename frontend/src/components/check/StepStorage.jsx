import { Box, Button, Collapse, SimpleGrid, Text } from '@chakra-ui/react'
import { PRE_ROOM_OPTIONS, SUHU_OPTIONS, TEMPAT_OPTIONS, isColdStorage } from '../../constants/food'
import Chip from '../ui/Chip'
import OptionCard from '../ui/OptionCard'
import StepHeader from './StepHeader'

function StepStorage({ answers, update, advance, next }) {
  const cold = isColdStorage(answers.suhu)
  const place = answers.suhu === 'freezer' ? 'freezer' : 'kulkas'

  const pilihTempat = (tempatSimpan) => {
    if (isColdStorage(answers.suhu)) {
      update({ tempatSimpan })
      return
    }
    advance({ tempatSimpan })
  }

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
            onClick={() => update({ suhu: option.id, preRoom: option.id === answers.suhu ? answers.preRoom : null })}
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
          <Text fontFamily="heading" fontSize="xl" fontWeight={600} mb={1}>
            Sebelum masuk {place}, sempat di luar berapa lama?
          </Text>
          <Text fontSize="sm" color="fg.muted" mb={4}>
            Opsional. Membantu AI memahami riwayat penyimpanan.
          </Text>
          <SimpleGrid columns={2} spacing={2}>
            {PRE_ROOM_OPTIONS.map((option) => (
              <Chip
                key={option.id}
                selected={answers.preRoom === option.id}
                onClick={() => advance({ preRoom: option.id })}
                py={3}
              >
                {option.label}
              </Chip>
            ))}
          </SimpleGrid>
          <Button variant="ghost" size="sm" mt={3} onClick={next}>
            Lewati →
          </Button>
        </Box>
      </Collapse>
    </Box>
  )
}

export default StepStorage
