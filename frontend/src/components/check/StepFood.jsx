import { useState } from 'react'
import { Box, Button, Flex, Input, Text } from '@chakra-ui/react'
import { QUICK_FOODS } from '../../constants/food'
import Chip from '../ui/Chip'
import PhotoUpload from './PhotoUpload'
import StepHeader from './StepHeader'

function StepFood({ answers, update, next }) {
  const [error, setError] = useState('')

  const handleContinue = () => {
    if (!answers.photoFile) {
      setError('Tambahkan foto makanannya dulu. Foto dibutuhkan untuk analisis AI.')
      return
    }
    next()
  }

  return (
    <Box>
      <StepHeader
        title="Makanan apa?"
        subtitle="Kirim foto makanannya. Nama makanan boleh ditambahkan supaya AI lebih paham."
      />

      <PhotoUpload answers={answers} update={update} onPhotoChange={() => setError('')} />
      {error && (
        <Text fontSize="sm" color="status.danger" mt={2}>
          {error}
        </Text>
      )}

      <Text textStyle="mono" color="fg.muted" mt={6} mb={3}>
        Nama makanan (opsional)
      </Text>

      <Input
        size="lg"
        h="56px"
        fontSize="lg"
        value={answers.foodName}
        onChange={(e) => update({ foodName: e.target.value })}
        onKeyDown={(e) => e.key === 'Enter' && handleContinue()}
        placeholder="opor ayam, nasi, buah potong…"
        aria-label="Nama makanan"
        maxLength={100}
      />

      <Flex wrap="wrap" gap={2} mt={4}>
        {QUICK_FOODS.map((food) => (
          <Chip key={food} selected={answers.foodName === food} onClick={() => update({ foodName: food })}>
            {food}
          </Chip>
        ))}
      </Flex>

      <Button variant="primary" size="lg" w="100%" mt={8} onClick={handleContinue}>
        Lanjut →
      </Button>
    </Box>
  )
}

export default StepFood
