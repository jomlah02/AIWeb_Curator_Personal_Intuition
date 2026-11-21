import { Box, Button, Heading, Text, VStack } from '@chakra-ui/react'
import Disclaimer from '../ui/Disclaimer'
import Label from '../ui/Label'
import Stamp from '../ui/Stamp'
import { DaftarMelewatiBatas } from './KeputusanDialog'

function TolakAturan({ data, opsi, onNewCheck }) {
  return (
    <VStack align="stretch" spacing={8} pt={3}>
      <Label tape tapeAt="38%" p={{ base: 5, sm: 7 }} animation="labelIn 0.4s ease-out both">
        <Text textStyle="mono" color="fg.muted">
          Pemeriksaan aturan
        </Text>
        <Heading as="h1" fontSize={{ base: '30px', sm: '38px' }} lineHeight="1.05" mt={3}>
          Melewati batas waktu simpan
        </Heading>
        <Box mt={5}>
          <Stamp status="danger" label="Tidak disarankan dimakan" size="lg" animate />
        </Box>
        <Text mt={5} color="fg.muted">
          {data.pesan}
        </Text>
      </Label>

      <Box>
        <Text textStyle="mono" color="fg.muted" mb={3}>
          Kenapa begini?
        </Text>
        <DaftarMelewatiBatas komponen={data.komponen_melewati_batas} opsi={opsi} />
      </Box>

      <Text fontSize="sm" color="fg.muted">
        Data sesi dan fotonya sudah dihapus dari server.
      </Text>

      <Button variant="primary" size="lg" onClick={onNewCheck}>
        Cek makanan lain
      </Button>
      <Disclaimer />
    </VStack>
  )
}

export default TolakAturan
