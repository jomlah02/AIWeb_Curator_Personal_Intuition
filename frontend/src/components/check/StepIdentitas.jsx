import { useState } from 'react'
import {
  Box,
  Button,
  Collapse,
  Flex,
  Heading,
  Input,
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
import Chip from '../ui/Chip'
import Label from '../ui/Label'
import TextButton from '../ui/TextButton'
import StepHeader from './StepHeader'

function PilihanAtribut({ judul, pilihan, terpilih, onPilih }) {
  return (
    <Box mt={3}>
      <Text fontFamily="mono" fontSize="11px" color="fg.subtle" textTransform="uppercase" letterSpacing="0.08em" mb={2}>
        {judul}
      </Text>
      <Flex wrap="wrap" gap={2}>
        {pilihan.map((opsi) => (
          <Chip key={opsi.kode} selected={terpilih === opsi.kode} onClick={() => onPilih(opsi.kode)} title={opsi.definisi}>
            {opsi.label}
          </Chip>
        ))}
      </Flex>
    </Box>
  )
}

function Dialog({ buka, judul, onTutup, children, tombol }) {
  return (
    <Modal isOpen={buka} onClose={onTutup} isCentered>
      <ModalOverlay />
      <ModalContent mx={4} bg="bg.surface" border="1.5px solid" borderColor="border" borderRadius="label">
        <ModalHeader fontFamily="heading">{judul}</ModalHeader>
        <ModalBody>{children}</ModalBody>
        <ModalFooter>
          <Stack direction={{ base: 'column', sm: 'row' }} spacing={2} w="100%">
            {tombol}
          </Stack>
        </ModalFooter>
      </ModalContent>
    </Modal>
  )
}

function StepIdentitas({ data, opsi, sibuk, onKoreksi, onKonfirmasi, onHentikan }) {
  const [komponen, setKomponen] = useState(data.komponen)
  const [bukaKoreksi, setBukaKoreksi] = useState(false)
  const [namaKoreksi, setNamaKoreksi] = useState('')
  const [dialogTidakSesuai, setDialogTidakSesuai] = useState(false)
  const [dialogKoreksiHabis, setDialogKoreksiHabis] = useState(false)

  const daftarTidakSesuai = data.ketidaksesuaian_data || []
  const koreksiHabis = data.sisa_koreksi <= 0

  const ubah = (indeks, perubahan) => {
    const baru = komponen.map((item, i) => {
      if (i === indeks) {
        return { ...item, ...perubahan }
      }
      return item
    })
    setKomponen(baru)
  }

  const kirimKoreksi = () => {
    if (koreksiHabis) {
      setDialogKoreksiHabis(true)
      return
    }
    if (namaKoreksi.trim().length < 2) return
    onKoreksi(namaKoreksi.trim())
  }

  const konfirmasi = () => {
    if (daftarTidakSesuai.length > 0) {
      setDialogTidakSesuai(true)
      return
    }
    onKonfirmasi(komponen)
  }

  const tetapLanjutkan = () => {
    setDialogTidakSesuai(false)
    setDialogKoreksiHabis(false)
    onKonfirmasi(komponen)
  }

  return (
    <Box>
      <Label tape mb={6}>
        <Text textStyle="mono" color="fg.muted">
          Hasil analisis AI
        </Text>
        <Heading as="h2" fontSize={{ base: '24px', sm: '28px' }} lineHeight="1.15" mt={2}>
          {data.nama_makanan}
        </Heading>
        <Text fontFamily="mono" fontSize="12px" color="fg.subtle" mt={2}>
          Perkiraan porsi untuk {data.porsi_orang} orang
        </Text>
        {data.kondisi_visual && (
          <Text mt={3} color="fg.muted">
            {data.kondisi_visual}
          </Text>
        )}
        {data.ketidaksesuaian_data && data.ketidaksesuaian_data.length > 0 && (
          <Box mt={4} pt={3} borderTop="1.5px dashed" borderColor="border.soft">
            <Text fontFamily="mono" fontSize="11px" color="status.caution" textTransform="uppercase" letterSpacing="0.08em">
              Tidak sesuai dengan datamu
            </Text>
            <VStack as="ul" align="stretch" spacing={1} mt={2} pl={4}>
              {data.ketidaksesuaian_data.map((teks) => (
                <Text as="li" key={teks} fontSize="sm" color="fg.muted">
                  {teks}
                </Text>
              ))}
            </VStack>
          </Box>
        )}
      </Label>

      <StepHeader
        title="Benar ini makanannya?"
        subtitle="Periksa komponen yang dikenali AI. Kalau kondisi atau cara masaknya kamu ubah, AI otomatis menyusun ulang pertanyaannya, tanpa memakai jatah koreksi."
      />

      <VStack align="stretch" spacing={4}>
        {komponen.map((item, indeks) => (
          <Box key={`${item.nama}-${indeks}`} p={4} border="1.5px solid" borderColor="border.soft" borderRadius="label" bg="bg.surface">
            <Text fontFamily="heading" fontSize="xl" fontWeight={600}>
              {labelOpsi(opsi, 'nama', item.nama)}
            </Text>
            <PilihanAtribut
              judul="Kondisi"
              pilihan={opsi ? opsi.kondisi : []}
              terpilih={item.kondisi}
              onPilih={(kode) => ubah(indeks, { kondisi: kode })}
            />
            <PilihanAtribut
              judul="Cara masak"
              pilihan={opsi ? opsi.teknik : []}
              terpilih={item.teknik}
              onPilih={(kode) => ubah(indeks, { teknik: kode })}
            />
          </Box>
        ))}
      </VStack>

      <Box mt={6}>
        <TextButton onClick={() => setBukaKoreksi((v) => !v)} aria-expanded={bukaKoreksi}>
          {bukaKoreksi ? '− Tutup koreksi' : `+ Bukan ini makanannya? Koreksi (sisa ${data.sisa_koreksi})`}
        </TextButton>
        <Collapse in={bukaKoreksi} animateOpacity>
          <Box pt={3}>
            <Input
              size="lg"
              value={namaKoreksi}
              onChange={(e) => setNamaKoreksi(e.target.value)}
              onKeyDown={(e) => e.key === 'Enter' && kirimKoreksi()}
              placeholder="tulis nama makanan yang benar"
              aria-label="Nama makanan yang benar"
              maxLength={100}
            />
            <Text fontSize="xs" color="fg.subtle" mt={2}>
              Nama ini menggantikan nama di Verdict 1, lalu AI menganalisis ulang dari awal: komponen, kondisi,
              dan pertanyaan adaptif dibuat baru.
            </Text>
            <Button mt={3} onClick={kirimKoreksi} isLoading={sibuk} isDisabled={!koreksiHabis && namaKoreksi.trim().length < 2} loadingText="Menganalisis ulang…">
              Analisis ulang dengan nama ini
            </Button>
          </Box>
        </Collapse>
      </Box>

      <Button variant="primary" size="lg" w="100%" mt={8} onClick={konfirmasi} isLoading={sibuk} loadingText="Menyiapkan pertanyaan…">
        Konfirmasi dan periksa aturan →
      </Button>
      <Text fontSize="xs" color="fg.subtle" mt={3}>
        Lolos pemeriksaan aturan hanya berarti kamu bisa lanjut ke pertanyaan, bukan berarti makanan pasti bisa dimakan.
      </Text>

      <Dialog
        buka={dialogTidakSesuai}
        judul="Ada yang tidak sesuai"
        onTutup={() => setDialogTidakSesuai(false)}
        tombol={
          <>
            <Button flex="1" onClick={() => setDialogTidakSesuai(false)}>
              Periksa lagi
            </Button>
            <Button variant="primary" flex="1" onClick={tetapLanjutkan} isLoading={sibuk}>
              Tetap lanjutkan
            </Button>
          </>
        }
      >
        <Text>AI menemukan perbedaan antara foto atau nama makanan dengan data yang kamu isi:</Text>
        <VStack as="ul" align="stretch" spacing={1} mt={3} pl={4}>
          {daftarTidakSesuai.map((teks) => (
            <Text as="li" key={teks} fontSize="sm" color="fg.muted">
              {teks}
            </Text>
          ))}
        </VStack>
        <Text fontSize="sm" color="fg.muted" mt={3}>
          Kalau datamu sudah benar, kamu tetap bisa lanjut. Perbedaan ini akan ikut dipertimbangkan dan hasilnya
          paling longgar menjadi "Perlu waspada".
        </Text>
      </Dialog>

      <Dialog
        buka={dialogKoreksiHabis}
        judul="Jatah koreksi sudah habis"
        onTutup={() => setDialogKoreksiHabis(false)}
        tombol={
          <>
            <Button variant="danger" flex="1" onClick={onHentikan} isLoading={sibuk}>
              Hentikan sesi
            </Button>
            <Button variant="primary" flex="1" onClick={tetapLanjutkan} isLoading={sibuk}>
              Lanjutkan analisa
            </Button>
          </>
        }
      >
        <Text>Kamu sudah memakai semua jatah analisis ulang untuk sesi ini.</Text>
        <Text fontSize="sm" color="fg.muted" mt={3}>
          Hentikan sesi untuk mulai cek baru dari awal (sesi dan fotonya dihapus), atau lanjutkan analisa dengan
          komponen yang sekarang tampil.
        </Text>
      </Dialog>
    </Box>
  )
}

export default StepIdentitas
