import { Box, Button, Flex, Heading, Stack, Text, VStack } from '@chakra-ui/react'
import Disclaimer from '../components/ui/Disclaimer'
import Label from '../components/ui/Label'
import LabelRows from '../components/ui/LabelRows'
import Stamp from '../components/ui/Stamp'
import TextButton from '../components/ui/TextButton'
import { getEstimasi } from '../constants/status'
import { useNow } from '../hooks/useNow'
import { batasWaktu } from '../lib/hasil'
import { formatMoment, formatTimeLeft, startOfMonth } from '../lib/time'

function SampleLabel() {
  return (
    <Box position="relative" maxW="360px" mx={{ base: 'auto', md: 0 }}>
      <Label tape tapeAt="62%" tilt={-2} p={5}>
        <Flex justify="space-between" align="start">
          <Text textStyle="mono" color="fg.muted">Nasi goreng</Text>
          <Text fontFamily="mono" fontSize="10px" color="fg.subtle">CONTOH</Text>
        </Flex>
        <Heading as="p" fontSize="24px" lineHeight="1.1" mt={2}>
          Perlu waspada
        </Heading>
        <Box mt={4}>
          <Stamp status="caution" label="Perlu waspada" />
        </Box>
        <Box mt={4} pt={3} borderTop="1.5px dashed" borderColor="border.soft">
          <LabelRows
            rows={[
              ['Simpan', 'suhu ruang, tertutup'],
              ['Lama', '1,5 jam'],
              ['Sisa', 'sekitar 30 menit'],
            ]}
          />
        </Box>
      </Label>
    </Box>
  )
}

function ReceiptLine({ label, value }) {
  return (
    <Flex align="baseline" gap={2} fontFamily="mono" fontSize="13px">
      <Text textTransform="uppercase" letterSpacing="0.06em">{label}</Text>
      <Box flex="1" borderBottom="1.5px dotted" borderColor="border.soft" transform="translateY(-4px)" />
      <Text fontWeight={600}>{String(value).padStart(2, '0')}</Text>
    </Flex>
  )
}

function HomePage({ user, riwayat, wizardInProgress, onNewCheck, onContinueCheck, onNavigate }) {
  const now = useNow()
  const items = riwayat.items
  const terbaru = items.slice(0, 3)
  const pengingatJatuhTempo = items.filter(
    (item) => item.ingatkan_pada && new Date(item.ingatkan_pada).getTime() <= now
  )

  const monthStart = startOfMonth(now)
  const bulanIni = items.filter((item) => new Date(item.dinilai_pada).getTime() >= monthStart)
  const tidakLayak = bulanIni.filter((item) => item.estimasi.kode === 'tidak_layak_dimakan').length
  const risikoPatogen = bulanIni.filter((item) => item.patogen_terlewati).length

  return (
    <VStack align="stretch" spacing={12}>
      <Box>
        <Text textStyle="mono" color="fg.muted" mb={4}>
          Halo, {user.name}
        </Text>
        <Heading as="h1" fontSize={{ base: '44px', sm: '60px' }} lineHeight="0.98" letterSpacing="-0.035em">
          Masih bisa
          <br />
          dimakan?
        </Heading>
        <Text color="fg.muted" mt={5} fontSize={{ base: 'md', sm: 'lg' }} maxW="440px">
          Kirim foto atau nama makanan, isi cara simpannya, lalu jawab beberapa pertanyaan. Kamu dapat estimasi kondisi makanan dan
          saran penyimpanan.
        </Text>
        <Stack direction={{ base: 'column', sm: 'row' }} spacing={2} mt={7}>
          <Button variant="primary" size="lg" onClick={onNewCheck}>
            Cek makanan →
          </Button>
          {wizardInProgress && (
            <Button size="lg" onClick={onContinueCheck}>
              Lanjutkan yang tadi
            </Button>
          )}
        </Stack>
      </Box>

      {pengingatJatuhTempo.length > 0 && (
        <Box p={4} border="1.5px dashed" borderColor="status.caution" borderRadius="label">
          <Text textStyle="mono" color="status.caution" mb={2}>
            Waktunya dicek lagi
          </Text>
          <VStack align="stretch" spacing={1}>
            {pengingatJatuhTempo.map((item) => (
              <Text key={item.id} fontSize="sm">
                {item.nama_makanan} · {formatMoment(new Date(item.ingatkan_pada).getTime(), now)}
              </Text>
            ))}
          </VStack>
        </Box>
      )}

      {!riwayat.memuat && terbaru.length === 0 ? (
        <Box pt={2}>
          <SampleLabel />
        </Box>
      ) : (
        <Box>
          <Flex justify="space-between" align="baseline" mb={4}>
            <Text textStyle="mono" color="fg.muted">Di kulkas kamu</Text>
            <TextButton fontSize="11px" onClick={() => onNavigate('kulkas')}>
              Lihat semua →
            </TextButton>
          </Flex>
          {riwayat.memuat && <Text color="fg.muted">Memuat…</Text>}
          {terbaru.length > 0 && (
            <Label p={0}>
              {terbaru.map((item, index) => {
                const estimasi = getEstimasi(item.estimasi.kode)
                const batas = batasWaktu(item)
                return (
                  <Flex
                    as="button"
                    type="button"
                    key={item.id}
                    onClick={() => onNavigate('kulkas')}
                    w="100%"
                    textAlign="left"
                    align="center"
                    gap={3}
                    px={4}
                    py={3.5}
                    borderTop={index === 0 ? 'none' : '1px dashed'}
                    borderColor="border.soft"
                    _hover={{ bg: 'bg.muted' }}
                  >
                    <Box flex="1" minW={0}>
                      <Text fontWeight={600} noOfLines={1}>{item.nama_makanan}</Text>
                      <Text fontFamily="mono" fontSize="11px" color={batas && batas <= now ? 'status.danger' : 'fg.subtle'} textTransform="uppercase">
                        {batas ? formatTimeLeft(batas, now) : 'tanpa batas waktu'}
                      </Text>
                    </Box>
                    <Stamp status={estimasi.status} label={estimasi.stempel} />
                  </Flex>
                )
              })}
            </Label>
          )}
        </Box>
      )}

      {bulanIni.length > 0 && (
        <Box maxW="360px" p={5} bg="bg.surface" border="1.5px dashed" borderColor="border" borderRadius="label">
          <Text textStyle="mono" color="fg.muted" mb={3}>Bulan ini</Text>
          <VStack align="stretch" spacing={2}>
            <ReceiptLine label="Dicek" value={bulanIni.length} />
            <ReceiptLine label="Tidak layak" value={tidakLayak} />
            <ReceiptLine label="Risiko patogen" value={risikoPatogen} />
          </VStack>
        </Box>
      )}

      <Disclaimer />
    </VStack>
  )
}

export default HomePage
