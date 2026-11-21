import {
  Box,
  Button,
  Modal,
  ModalBody,
  ModalContent,
  ModalFooter,
  ModalHeader,
  ModalOverlay,
  Stack,
  Text,
  VStack,
} from '@chakra-ui/react'
import { labelOpsi } from '../../constants/food'
import { formatMenit } from '../../lib/time'

function DaftarMelewatiBatas({ komponen, opsi }) {
  return (
    <VStack align="stretch" spacing={3}>
      {komponen.map((item, indeks) => (
        <Box key={`${item.nama}-${indeks}`} pl={4} borderLeft="3px solid" borderColor="status.danger" borderRadius={0}>
          <Text fontWeight={600}>
            {labelOpsi(opsi, 'nama', item.nama)}
            <Text as="span" fontFamily="mono" fontSize="11px" color="fg.subtle" ml={2}>
              {labelOpsi(opsi, 'kondisi', item.kondisi).toLowerCase()} · {labelOpsi(opsi, 'teknik', item.teknik).toLowerCase()}
            </Text>
          </Text>
          {item.batas_menit !== null && (
            <Text fontFamily="mono" fontSize="12px" color="status.danger" mt={1}>
              Batas {formatMenit(item.batas_menit)}
            </Text>
          )}
          {item.teks_edukasi && (
            <Text fontSize="sm" color="fg.muted" mt={1}>
              {item.teks_edukasi}
            </Text>
          )}
        </Box>
      ))}
    </VStack>
  )
}

function KeputusanDialog({ data, opsi, sibuk, onPilih }) {
  return (
    <>
      <Box p={5} border="1.5px dashed" borderColor="status.danger" borderRadius="label">
        <Text textStyle="mono" color="status.danger" mb={3}>
          Menunggu keputusanmu
        </Text>
        <DaftarMelewatiBatas komponen={data.komponen_melewati_batas} opsi={opsi} />
      </Box>

      <Modal isOpen onClose={() => {}} isCentered closeOnOverlayClick={false} closeOnEsc={false} size="lg">
        <ModalOverlay />
        <ModalContent mx={4} bg="bg.surface" border="1.5px solid" borderColor="border" borderRadius="label">
          <ModalHeader fontFamily="heading">Sebagian komponen melewati batas</ModalHeader>
          <ModalBody>
            <Text mb={5}>{data.pesan}</Text>
            <DaftarMelewatiBatas komponen={data.komponen_melewati_batas} opsi={opsi} />
          </ModalBody>
          <ModalFooter>
            <Stack direction={{ base: 'column', sm: 'row' }} spacing={2} w="100%">
              <Button variant="primary" flex="1" onClick={() => onPilih('lanjut')} isLoading={sibuk}>
                Lanjutkan analisis
              </Button>
              <Button flex="1" onClick={() => onPilih('selesai')} isDisabled={sibuk}>
                Selesaikan sesi
              </Button>
            </Stack>
          </ModalFooter>
        </ModalContent>
      </Modal>
    </>
  )
}

export { DaftarMelewatiBatas }
export default KeputusanDialog
