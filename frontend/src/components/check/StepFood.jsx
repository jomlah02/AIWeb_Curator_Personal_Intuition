import { useState } from 'react'
import { Box, Button, Flex, Input, InputGroup, InputRightElement, Text } from '@chakra-ui/react'
import { QUICK_FOODS } from '../../constants/food'
import Chip from '../ui/Chip'
import PhotoUpload from './PhotoUpload'
import StepHeader from './StepHeader'

function StepFood({ answers, update, next }) {
  const [error, setError] = useState('')

  const isiNama = (nama) => {
    update({ foodName: nama })
    setError('')
  }

  const pilihCepat = (food) => {
    if (answers.foodName === food) {
      isiNama('')
      return
    }
    isiNama(food)
  }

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

      <InputGroup size="lg">
        <Input
          h="56px"
          fontSize="lg"
          pr="56px"
          value={answers.foodName}
          onChange={(e) => isiNama(e.target.value)}
          onKeyDown={(e) => e.key === 'Enter' && handleContinue()}
          placeholder="opor ayam, nasi, buah potong…"
          aria-label="Nama makanan"
          maxLength={100}
        />
        {answers.foodName && (
          <InputRightElement h="56px" w="56px">
            <Button size="sm" variant="ghost" onClick={() => isiNama('')} aria-label="Hapus nama makanan">
              ✕
            </Button>
          </InputRightElement>
        )}
      </InputGroup>

      <Flex wrap="wrap" gap={2} mt={4}>
        {QUICK_FOODS.map((food) => (
          <Chip
            key={food}
            selected={answers.foodName === food}
            onClick={() => pilihCepat(food)}
          >
            {food}
          </Chip>
        ))}
      </Flex>

      <Text fontSize="xs" color="fg.subtle" mt={2}>
        Ketuk pilihan yang sama sekali lagi, atau tombol ✕, untuk menghapus nama makanan.
      </Text>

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
