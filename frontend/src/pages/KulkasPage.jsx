import { Box, Button, Heading, Text, VStack } from '@chakra-ui/react'
import KulkasItemCard from '../components/kulkas/KulkasItemCard'
import Disclaimer from '../components/ui/Disclaimer'
import { useNow } from '../hooks/useNow'

const TILTS = [-0.6, 0.5, -0.3, 0.7, -0.5]
const TAPES = ['50%', '30%', '68%', '42%', '60%']

function KulkasPage({ riwayat, opsi, onNewCheck }) {
  const now = useNow()

  return (
    <VStack align="stretch" spacing={7}>
      <Box>
        <Heading as="h1" fontSize={{ base: '34px', sm: '42px' }} lineHeight="1.05">
          Kulkas saya
        </Heading>
        <Text color="fg.muted" mt={2}>
          Semua hasil cek yang tersimpan di akunmu, dari yang terbaru.
        </Text>
      </Box>

      {riwayat.memuat && <Text color="fg.muted">Memuat riwayat…</Text>}

      {!riwayat.memuat && riwayat.galat && (
        <Box>
          <Text color="status.danger">{riwayat.galat}</Text>
          <Button size="sm" mt={3} onClick={riwayat.muatUlang}>
            Coba lagi
          </Button>
        </Box>
      )}

      {!riwayat.memuat && !riwayat.galat && riwayat.items.length === 0 && (
        <Box py={10} px={6} textAlign="center" border="1.5px dashed" borderColor="border.soft" borderRadius="label">
          <Text fontFamily="heading" fontSize="2xl" fontWeight={600}>
            Masih kosong.
          </Text>
          <Text color="fg.muted" mt={2} maxW="320px" mx="auto">
            Setiap makanan yang selesai kamu cek akan ditempel di sini, lengkap dengan sisa waktunya.
          </Text>
          <Button variant="primary" mt={6} onClick={onNewCheck}>
            Cek makanan
          </Button>
        </Box>
      )}

      {!riwayat.memuat && riwayat.items.length > 0 && (
        <VStack align="stretch" spacing={7} pt={2}>
          {riwayat.items.map((item, index) => (
            <KulkasItemCard
              key={item.id}
              item={item}
              opsi={opsi}
              now={now}
              tilt={TILTS[index % TILTS.length]}
              tapeAt={TAPES[index % TAPES.length]}
              onAturPengingat={riwayat.aturPengingat}
              onHapus={riwayat.hapus}
              onCekBaru={onNewCheck}
            />
          ))}
        </VStack>
      )}

      <Disclaimer />
    </VStack>
  )
}

export default KulkasPage
