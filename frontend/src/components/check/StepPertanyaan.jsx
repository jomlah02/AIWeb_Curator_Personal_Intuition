import { useState } from 'react'
import { Box, Button, Flex, HStack, Text, VStack } from '@chakra-ui/react'
import { INDERA_LABELS, labelOpsi } from '../../constants/food'
import OptionCard from '../ui/OptionCard'
import TextButton from '../ui/TextButton'
import StepHeader from './StepHeader'

const JEDA_LANJUT = 180

function RingkasanJawaban({ pertanyaan, jawaban, indeksAktif, onPilih }) {
  const daftar = []

  pertanyaan.forEach((item, indeks) => {
    const kode = jawaban[String(item.nomor)]
    if (indeks === indeksAktif || !kode) return

    const pilihan = item.opsi.find((opsi) => opsi.kode === kode)
    if (pilihan) daftar.push({ indeks, teks: `${indeks + 1}. ${pilihan.teks}` })
  })

  if (daftar.length === 0) return null

  return (
    <Flex wrap="wrap" columnGap={2} rowGap={1} align="baseline" fontFamily="mono" fontSize="12px" mb={6}>
      {daftar.map((item, i) => (
        <Flex key={item.indeks} align="baseline" gap={2}>
          {i > 0 && (
            <Text as="span" color="fg.subtle" aria-hidden="true">
              /
            </Text>
          )}
          <Box
            as="button"
            type="button"
            onClick={() => onPilih(item.indeks)}
            color="fg.muted"
            textDecoration="underline"
            textDecorationStyle="dotted"
            textUnderlineOffset="3px"
            _hover={{ color: 'fg', textDecorationStyle: 'solid' }}
            title="Ketuk untuk mengubah"
          >
            {item.teks}
          </Box>
        </Flex>
      ))}
    </Flex>
  )
}

function StepPertanyaan({ data, opsi, sibuk, onKirim }) {
  const [jawaban, setJawaban] = useState({})
  const [indeks, setIndeks] = useState(0)

  const pertanyaan = data.pertanyaan || []
  const jumlah = pertanyaan.length
  const terjawab = pertanyaan.filter((item) => jawaban[String(item.nomor)]).length
  const lengkap = terjawab === jumlah

  if (data.jawaban_tersimpan) {
    return (
      <Box>
        <StepHeader
          title="Jawabanmu sudah tersimpan"
          subtitle="Hasil akhir belum berhasil disusun sebelumnya. Coba susun lagi sekarang."
        />
        <Button variant="primary" size="lg" w="100%" onClick={() => onKirim({})} isLoading={sibuk} loadingText="Menyusun hasil…">
          Susun hasil akhir →
        </Button>
      </Box>
    )
  }

  if (jumlah === 0) {
    return (
      <Box>
        <StepHeader title="Tidak ada pertanyaan" subtitle="Tidak ada pertanyaan untuk komponen yang tersisa. Kamu bisa langsung melihat hasilnya." />
        <Button variant="primary" size="lg" w="100%" onClick={() => onKirim({})} isLoading={sibuk} loadingText="Menyusun hasil…">
          Lihat hasil →
        </Button>
      </Box>
    )
  }

  const item = pertanyaan[indeks]
  const kunci = String(item.nomor)
  const pertanyaanTerakhir = indeks === jumlah - 1
  const sudahDijawab = Boolean(jawaban[kunci])

  const komponen = data.komponen && data.komponen[item.komponen_ke]
  let namaKomponen = ''
  if (komponen) namaKomponen = labelOpsi(opsi, 'nama', komponen.nama)

  const pilih = (kode) => {
    setJawaban({ ...jawaban, [kunci]: kode })

    if (!pertanyaanTerakhir) {
      setTimeout(() => {
        setIndeks(indeks + 1)
        window.scrollTo({ top: 0 })
      }, JEDA_LANJUT)
    }
  }

  const pindahKe = (tujuan) => {
    setIndeks(tujuan)
    window.scrollTo({ top: 0 })
  }

  return (
    <Box>
      <Flex align="center" justify="space-between" mb={3} minH="20px">
        {indeks > 0 ? (
          <TextButton onClick={() => pindahKe(indeks - 1)}>← Pertanyaan sebelumnya</TextButton>
        ) : (
          <Text textStyle="mono" color="fg.muted">
            Cek dengan inderamu
          </Text>
        )}
        <Text fontFamily="mono" fontSize="xs" color="fg">
          {indeks + 1}/{jumlah}
        </Text>
      </Flex>

      <HStack spacing={1} mb={6} aria-label={`Pertanyaan ${indeks + 1} dari ${jumlah}`} role="img">
        {pertanyaan.map((satu, i) => (
          <Box
            key={satu.nomor}
            flex="1"
            h="3px"
            bg={i <= indeks || jawaban[String(satu.nomor)] ? 'fg' : 'border.soft'}
            transition="background-color 0.25s ease"
          />
        ))}
      </HStack>

      <RingkasanJawaban pertanyaan={pertanyaan} jawaban={jawaban} indeksAktif={indeks} onPilih={pindahKe} />

      <Box key={kunci} animation="stepIn 0.26s ease-out both">
        <Text textStyle="mono" color="fg.muted" mb={2}>
          {INDERA_LABELS[item.indera]}
          {namaKomponen && ` · ${namaKomponen}`}
        </Text>
        <StepHeader
          title={item.instruksi_cek}
          subtitle="Jangan mencicipi. Lihat, cium dari jarak sekitar satu jengkal, atau raba dengan alat bersih."
        />

        <VStack align="stretch" spacing={2}>
          {item.opsi.map((pilihan) => (
            <OptionCard
              key={pilihan.kode}
              title={pilihan.teks}
              selected={jawaban[kunci] === pilihan.kode}
              onClick={() => pilih(pilihan.kode)}
            />
          ))}
        </VStack>
      </Box>

      {!pertanyaanTerakhir && (
        <>
          <Button
            variant="primary"
            size="lg"
            w="100%"
            mt={8}
            onClick={() => pindahKe(indeks + 1)}
            isDisabled={!sudahDijawab}
          >
            Lanjut →
          </Button>
          {!sudahDijawab && (
            <Text fontSize="sm" color="fg.muted" mt={2}>
              Pilih jawaban di atas untuk lanjut.
            </Text>
          )}
        </>
      )}

      {pertanyaanTerakhir && (
        <>
          <Button
            variant="primary"
            size="lg"
            w="100%"
            mt={8}
            onClick={() => onKirim(jawaban)}
            isDisabled={!lengkap}
            isLoading={sibuk}
            loadingText="Menyusun hasil…"
          >
            Lihat hasil →
          </Button>
          {!lengkap && (
            <Text fontSize="sm" color="fg.muted" mt={2}>
              Pilih jawaban di atas untuk melihat hasil.
            </Text>
          )}
        </>
      )}
    </Box>
  )
}

export default StepPertanyaan
