import { Box, Flex, Text } from '@chakra-ui/react'
import { getSuhu, getTempat } from '../../constants/food'
import { CHECK_STEPS, isStepAnswered } from '../../hooks/useCheckWizard'
import { formatAgo, getDurasi } from '../../lib/time'

function labelFor(step, answers, now) {
  if (step === 'food') return answers.foodName.trim() || 'foto makanan'
  if (step === 'time') {
    const durasi = getDurasi(answers.cookedChoice)
    if (durasi) return `masak ${durasi.label} lalu`
    return `masak ${formatAgo(answers.cookedAt, now)}`
  }
  if (step === 'storage') {
    const suhu = getSuhu(answers.suhu)
    const tempat = getTempat(answers.tempatSimpan)
    return `${suhu ? suhu.label.toLowerCase() : ''}, ${tempat ? tempat.label.toLowerCase() : ''}`
  }
  return ''
}

function AnswerSummary({ answers, currentStep, onEdit, now }) {
  const items = CHECK_STEPS.map((step, index) => ({ step, index })).filter(
    ({ step, index }) => index !== currentStep && isStepAnswered(step, answers)
  )

  if (items.length === 0) return null

  return (
    <Flex wrap="wrap" columnGap={2} rowGap={1} align="baseline" fontFamily="mono" fontSize="12px">
      {items.map(({ step, index }, i) => (
        <Flex key={step} align="baseline" gap={2}>
          {i > 0 && <Text as="span" color="fg.subtle" aria-hidden="true">/</Text>}
          <Box
            as="button"
            type="button"
            onClick={() => onEdit(index)}
            color="fg.muted"
            textDecoration="underline"
            textDecorationStyle="dotted"
            textUnderlineOffset="3px"
            _hover={{ color: 'fg', textDecorationStyle: 'solid' }}
            title="Ketuk untuk mengubah"
          >
            {labelFor(step, answers, now)}
          </Box>
        </Flex>
      ))}
    </Flex>
  )
}

export default AnswerSummary
