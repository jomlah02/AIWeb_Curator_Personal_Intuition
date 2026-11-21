import { useRef, useState } from 'react'
import { Box, Button, Flex, Image, Text } from '@chakra-ui/react'
import { MAKS_UKURAN_FOTO, TIPE_FOTO, kompresFoto } from '../../lib/image'

function PhotoUpload({ answers, update, onPhotoChange }) {
  const fileInputRef = useRef(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  const handleFile = async (file) => {
    setError('')
    if (!file) return
    if (!TIPE_FOTO.includes(file.type)) {
      setError('Pilih foto berformat JPG, PNG, atau WEBP.')
      return
    }
    setLoading(true)
    try {
      const photoFile = await kompresFoto(file)
      if (photoFile.size > MAKS_UKURAN_FOTO) {
        setError('Ukuran foto masih lebih dari 5 MB. Coba foto lain.')
        return
      }
      if (answers.imagePreview) URL.revokeObjectURL(answers.imagePreview)
      update({ photoFile, imagePreview: URL.createObjectURL(photoFile) })
      if (onPhotoChange) onPhotoChange()
    } catch {
      setError('Fotonya gagal dibuka. Coba foto lain.')
    } finally {
      setLoading(false)
    }
  }

  const removePhoto = () => {
    if (answers.imagePreview) URL.revokeObjectURL(answers.imagePreview)
    update({ photoFile: null, imagePreview: null })
    if (onPhotoChange) onPhotoChange()
    if (fileInputRef.current) fileInputRef.current.value = ''
  }

  return (
    <Box>
      <input
        ref={fileInputRef}
        type="file"
        accept="image/jpeg,image/png,image/webp"
        hidden
        onChange={(e) => handleFile(e.target.files && e.target.files[0])}
      />

      {answers.imagePreview ? (
        <Box>
          <Box p={2} pb={8} bg="bg.surface" border="1.5px solid" borderColor="border" borderRadius="label" maxW="280px" transform="rotate(-1.5deg)">
            <Image src={answers.imagePreview} alt="Foto makanan" w="100%" maxH="240px" objectFit="cover" />
          </Box>
          <Button variant="ghost" size="sm" mt={3} onClick={removePhoto}>
            Hapus foto
          </Button>
        </Box>
      ) : (
        <Flex
          as="button"
          type="button"
          onClick={() => fileInputRef.current && fileInputRef.current.click()}
          w="100%"
          direction="column"
          align="center"
          justify="center"
          gap={1}
          py={9}
          borderRadius="label"
          border="1.5px dashed"
          borderColor="border"
          color="fg.muted"
          _hover={{ bg: 'bg.surface', color: 'fg' }}
        >
          <Text textStyle="mono">{loading ? 'Memproses foto…' : '+ Tambah foto'}</Text>
          <Text fontSize="sm" color="fg.subtle">dari kamera atau galeri, JPG/PNG/WEBP</Text>
        </Flex>
      )}
      {error && (
        <Text fontSize="sm" color="status.danger" mt={2}>
          {error}
        </Text>
      )}
    </Box>
  )
}

export default PhotoUpload
