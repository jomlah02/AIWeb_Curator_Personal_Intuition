import { useState } from 'react'
import { Box, Button, Text, VStack } from '@chakra-ui/react'
import { INDERA_LABELS, labelOpsi } from '../../constants/food'
import OptionCard from '../ui/OptionCard'
import StepHeader from './StepHeader'

function StepPertanyaan({ data, opsi, sibuk, onKirim }) {
  const [jawaban, setJawaban] = useState({})
  const pertanyaan = data.pertanyaan || []
  const terjawab = pertanyaan.filter((item) => jawaban[String(item.nomor)]).length
  const lengkap = terjawab === pertanyaan.length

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

  const namaKomponen = (indeks) => {
    const item = data.komponen && data.komponen[indeks]
    return item ? labelOpsi(opsi, 'nama', item.nama) : ''
  }

  return (
    <Box>
      <StepHeader
        title="Sekarang cek dengan inderamu"
        subtitle="Jangan mencicipi makanan. Jawab sesuai yang kamu lihat, cium dari jarak sekitar satu jengkal, dan raba dengan alat bersih."
      />

      {pertanyaan.length === 0 && (
        <Text color="fg.muted" mb={6}>
          Tidak ada pertanyaan untuk komponen yang tersisa. Kamu bisa langsung melihat hasilnya.
        </Text>
      )}

      <VStack align="stretch" spacing={8}>
        {pertanyaan.map((item) => {
          const kunci = String(item.nomor)
          return (
            <Box key={kunci}>
              <Text textStyle="mono" color="fg.muted" mb={2}>
                {String(item.nomor).padStart(2, '0')} · {INDERA_LABELS[item.indera]} · {namaKomponen(item.komponen_ke)}
              </Text>
              <Text fontFamily="heading" fontSize="xl" fontWeight={600} lineHeight="1.3" mb={3}>
                {item.instruksi_cek}
              </Text>
              <VStack align="stretch" spacing={2}>
                {item.opsi.map((pilihan) => (
                  <OptionCard
                    key={pilihan.kode}
                    title={pilihan.teks}
                    selected={jawaban[kunci] === pilihan.kode}
                    onClick={() => setJawaban((prev) => ({ ...prev, [kunci]: pilihan.kode }))}
                  />
                ))}
              </VStack>
            </Box>
          )
        })}
      </VStack>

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
      {pertanyaan.length > 0 && (
        <Text fontFamily="mono" fontSize="12px" color="fg.subtle" mt={2}>
          {terjawab}/{pertanyaan.length} dijawab
        </Text>
      )}
    </Box>
  )
}

export default StepPertanyaan
