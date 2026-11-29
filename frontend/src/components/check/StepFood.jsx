import { useState } from 'react'
import { Box, Button, Flex, Input, Text } from '@chakra-ui/react'
import { QUICK_FOODS } from '../../constants/food'
import Chip from '../ui/Chip'
import PhotoUpload from './PhotoUpload'
import StepHeader from './StepHeader'

function StepFood({ answers, update, next }) {
  const [error, setError] = useState('')

  const handleContinue = () => {
    const adaFoto = Boolean(answers.photoFile)
    const namaPanjang = answers.foodName.trim().length

    if (!adaFoto && namaPanjang === 0) {
      setError('Isi salah satu: tambahkan foto atau tulis nama makanannya.')
      return
    }
    if (!adaFoto && namaPanjang < 2) {
      setError('Nama makanan minimal 2 huruf.')
      return
    }
    next()
  }

  return (
    <Box>
      <StepHeader
        title="Makanan apa?"
        subtitle="Isi salah satu: foto makanan atau nama makanannya. Mengisi keduanya membuat analisis AI lebih tepat."
      />

      <Text textStyle="mono" color="fg.muted" mb={3}>
        Foto makanan
      </Text>
      <PhotoUpload answers={answers} update={update} onPhotoChange={() => setError('')} />

      <Text textStyle="mono" color="fg.muted" mt={6} mb={3}>
        Nama makanan
      </Text>

      <Input
        size="lg"
        h="56px"
        fontSize="lg"
        value={answers.foodName}
        onChange={(e) => {
          update({ foodName: e.target.value })
          setError('')
        }}
        onKeyDown={(e) => e.key === 'Enter' && handleContinue()}
        placeholder="opor ayam, nasi, buah potong…"
        aria-label="Nama makanan"
        maxLength={100}
      />

      <Flex wrap="wrap" gap={2} mt={4}>
        {QUICK_FOODS.map((food) => (
          <Chip
            key={food}
            selected={answers.foodName === food}
            onClick={() => {
              update({ foodName: food })
              setError('')
            }}
          >
            {food}
          </Chip>
        ))}
      </Flex>

      {error && (
        <Text fontSize="sm" color="status.danger" mt={4}>
          {error}
        </Text>
      )}

      <Button variant="primary" size="lg" w="100%" mt={8} onClick={handleContinue}>
        Lanjut →
      </Button>
    </Box>
  )
}

export default StepFood
