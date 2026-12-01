import {
  Box,
  Button,
  Input,
  Modal,
  ModalBody,
  ModalContent,
  ModalFooter,
  ModalHeader,
  ModalOverlay,
  Stack,
  Text,
  Textarea,
} from '@chakra-ui/react'
import StepHeader from './StepHeader'

function StepExtras({ answers, update, submit, sibuk, tanyaPanas, jawabPanas, batalTanyaPanas }) {
  const kirim = () => submit(null)
  const adaFoto = Boolean(answers.photoFile)

  return (
    <Box>
      <StepHeader
        title="Ada catatan tambahan? (opsional)"
        subtitle="Semua isian di sini opsional dan boleh dilewati. Catatan hanya dipakai sebagai konteks, tidak membuat hasil lebih longgar."
      />

      <Text as="label" htmlFor="catatan" textStyle="mono" color="fg.muted" display="block" mb={2}>
        Catatan (opsional)
      </Text>
      <Textarea
        id="catatan"
        rows={3}
        value={answers.notes}
        onChange={(e) => update({ notes: e.target.value })}
        placeholder="sisa makan siang kantor, wadah tutup biru…"
        maxLength={800}
      />

      <Text as="label" htmlFor="tempat-detail" textStyle="mono" color="fg.muted" display="block" mt={6} mb={2}>
        Ditaruh di mana persisnya? (opsional)
      </Text>
      <Input
        id="tempat-detail"
        size="lg"
        value={answers.tempatDetail}
        onChange={(e) => update({ tempatDetail: e.target.value })}
        placeholder="di meja makan, rak kulkas paling bawah…"
        maxLength={500}
      />

      <Text as="label" htmlFor="suhu-angka" textStyle="mono" color="fg.muted" display="block" mt={6} mb={2}>
        Suhu sekitar dalam °C (opsional)
      </Text>
      <Input
        id="suhu-angka"
        type="number"
        inputMode="decimal"
        size="lg"
        fontFamily="mono"
        maxW="200px"
        value={answers.suhuAngka}
        onChange={(e) => update({ suhuAngka: e.target.value })}
        placeholder="misalnya 30"
      />

      {adaFoto && (
        <Box mt={6} p={4} bg="bg.muted" borderRadius="label">
          <Text textStyle="mono" fontSize="11px" color="fg.muted" mb={1}>
            Tentang fotomu
          </Text>
          <Text fontSize="sm" color="fg.muted">
            Foto akan dikirim ke sistem untuk dianalisis AI. Foto disimpan privat di server CuPI, tidak bisa dibuka
            orang lain, dan ikut terhapus saat sesinya dihapus.
          </Text>
        </Box>
      )}

      <Button
        variant="primary"
        size="lg"
        w="100%"
        mt={7}
        onClick={kirim}
        isLoading={sibuk}
        loadingText="Menganalisis…"
      >
        Kirim dan analisis →
      </Button>

      <Modal isOpen={tanyaPanas} onClose={batalTanyaPanas} isCentered closeOnOverlayClick={false}>
        <ModalOverlay />
        <ModalContent mx={4} bg="bg.surface" border="1.5px solid" borderColor="border" borderRadius="label">
          <ModalHeader fontFamily="heading">Dijaga tetap panas?</ModalHeader>
          <ModalBody>
            <Text>Apakah makanan ini terus dijaga di atas 60°C selama itu?</Text>
            <Text fontSize="sm" color="fg.muted" mt={2}>
              Jika tidak, makanan akan dihitung seperti disimpan di suhu ruang.
            </Text>
          </ModalBody>
          <ModalFooter>
            <Stack direction={{ base: 'column', sm: 'row' }} spacing={2} w="100%">
              <Button variant="primary" flex="1" onClick={() => jawabPanas(true)}>
                Ya, terus di atas 60°C
              </Button>
              <Button flex="1" onClick={() => jawabPanas(false)}>
                Tidak / tidak yakin
              </Button>
            </Stack>
          </ModalFooter>
        </ModalContent>
      </Modal>
    </Box>
  )
}

export default StepExtras
