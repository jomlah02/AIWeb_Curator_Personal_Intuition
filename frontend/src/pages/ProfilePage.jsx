import { useState } from 'react'
import { Box, Button, Collapse, Flex, Heading, Switch, Text, VStack, useColorMode } from '@chakra-ui/react'
import Label from '../components/ui/Label'
import LabelRows from '../components/ui/LabelRows'
import { REFERENSI, TIM } from '../constants/tentang'

function JudulBagian({ label, judul }) {
  return (
    <Box borderBottom="2px solid" borderColor="fg" pb={2} mb={5}>
      <Text textStyle="mono" color="fg.muted">
        {label}
      </Text>
      <Heading as="h2" fontSize={{ base: '26px', sm: '30px' }} lineHeight="1.1" mt={1}>
        {judul}
      </Heading>
    </Box>
  )
}

function AnggotaTim({ anggota }) {
  const [buka, setBuka] = useState(false)

  return (
    <Box borderTop="1px dashed" borderColor="border.soft" py={3}>
      <Flex
        as="button"
        type="button"
        w="100%"
        textAlign="left"
        justify="space-between"
        align="start"
        gap={3}
        onClick={() => setBuka(!buka)}
        aria-expanded={buka}
      >
        <Box>
          <Text fontWeight={700}>{anggota.nama}</Text>
          <Text fontFamily="mono" fontSize="11px" color="fg.muted" mt={0.5}>
            {anggota.peran} · {anggota.jabatan}
          </Text>
        </Box>
        <Text textStyle="mono" fontSize="11px" color="fg.muted" flexShrink={0} pt={1}>
          {buka ? '− Tutup' : '+ Detail'}
        </Text>
      </Flex>
      <Collapse in={buka} animateOpacity>
        <VStack as="ul" align="stretch" spacing={1} mt={3} pl={5} fontSize="sm" color="fg.muted">
          {anggota.tugas.map((tugas) => (
            <Text as="li" key={tugas}>
              {tugas}
            </Text>
          ))}
        </VStack>
      </Collapse>
    </Box>
  )
}

function ProfilePage({ user, jumlahHasil, onKeluar }) {
  const { colorMode, toggleColorMode } = useColorMode()
  const [keluar, setKeluar] = useState(false)

  const handleKeluar = async () => {
    setKeluar(true)
    await onKeluar()
  }

  return (
    <VStack align="stretch" spacing={14}>
      <Box as="section">
        <JudulBagian label="Data pribadi & pengaturan" judul="Akun saya" />

        <VStack align="stretch" spacing={7} p={{ base: 4, sm: 5 }} bg="bg.surface" border="1.5px solid" borderColor="border" borderRadius="label">
          <Box>
            <Text textStyle="mono" color="fg.muted" mb={3}>
              Data akun
            </Text>
            <LabelRows
              rows={[
                ['Nama', user.name],
                ['Email', user.email],
              ]}
            />
          </Box>

          <Box>
            <Text textStyle="mono" color="fg.muted" mb={1}>
              Pengaturan
            </Text>
            <Flex as="label" htmlFor="dark-mode" align="center" justify="space-between" gap={4} py={3} cursor="pointer">
              <Box>
                <Text fontWeight={600}>Mode gelap</Text>
                <Text fontSize="sm" color="fg.muted" mt={0.5}>
                  Lebih nyaman dipakai malam hari.
                </Text>
              </Box>
              <Switch id="dark-mode" isChecked={colorMode === 'dark'} onChange={toggleColorMode} />
            </Flex>
          </Box>

          <Box>
            <Text textStyle="mono" color="fg.muted" mb={2}>
              Data tersimpan
            </Text>
            <Text color="fg.muted">
              {jumlahHasil} hasil tersimpan di akunmu. Foto hanya dikirim ke sistem untuk dianalisis, disimpan
              privat di server, dan ikut terhapus saat sesinya dihapus.
            </Text>
          </Box>

          <Box pt={5} borderTop="1.5px dashed" borderColor="border.soft">
            <Button variant="danger" size="md" w={{ base: '100%', sm: 'auto' }} onClick={handleKeluar} isLoading={keluar}>
              Logout dari akun
            </Button>
            <Text fontSize="xs" color="fg.subtle" mt={2}>
              Kamu akan keluar dari CuPI di perangkat ini. Data dan hasil tetap tersimpan di akunmu.
            </Text>
          </Box>
        </VStack>
      </Box>

      <Box as="section">
        <JudulBagian label="Produk, tim & sumber data" judul="Tentang CuPI" />

        <Label tape tapeAt="20%" tilt={0.6}>
          <Text textStyle="mono" color="brand" mb={2}>
            Konsep orisinal · Karya tim
          </Text>
          <Text fontFamily="heading" fontSize="xl" fontWeight={600} lineHeight="1.35">
            CuPI (Curator Personal Intuition) berawal dari ide Yehezkiel Gunawan, lalu dikembangkan bersama
            tim.
          </Text>
          <Text mt={3} color="fg.muted">
            Konsep, alur pengecekan, dan aturan masa simpannya kami susun sendiri dengan satu tujuan: membantu
            kamu memutuskan nasib makanan sisa dengan lebih tepat, sehingga makanan yang masih layak tidak
            terbuang sia-sia (SDGs 12.3). Untuk penyesuaian dan perawatan lanjutannya, kami juga memanfaatkan
            berbagai alat bantu pengembangan.
          </Text>
          <Text mt={3} color="fg.muted">
            Cara kerjanya: AI mengenali makanan dari foto atau namanya, sistem mencocokkan cara simpannya dengan
            aturan masa simpan dan batas patogen dari sumber resmi, lalu inderamu sendiri ikut menilai lewat
            pertanyaan yang disesuaikan.
          </Text>
          <Text fontSize="sm" color="fg.muted" mt={4}>
            Ini estimasi, bukan vonis keamanan dan bukan pengganti uji laboratorium.
          </Text>
        </Label>

        <Box mt={9}>
          <Text textStyle="mono" color="fg.muted" mb={2}>
            Tim di balik CuPI
          </Text>
          <Text fontSize="sm" color="fg.muted" mb={2}>
            Ketuk nama untuk melihat perannya di proyek ini.
          </Text>
          <Box borderBottom="1px dashed" borderColor="border.soft">
            {TIM.map((anggota) => (
              <AnggotaTim key={anggota.id} anggota={anggota} />
            ))}
          </Box>
        </Box>

        <Box mt={9}>
          <Text textStyle="mono" color="fg.muted" mb={3}>
            Sumber data aturan
          </Text>
          <VStack as="ul" align="stretch" spacing={2} pl={5} fontSize="sm">
            {REFERENSI.map((sumber) => (
              <Text as="li" key={sumber.lembaga}>
                <Text as="span" fontWeight={600}>
                  {sumber.lembaga}
                </Text>
                <Text as="span" color="fg.muted">
                  : {sumber.isi}
                </Text>
              </Text>
            ))}
          </VStack>
          <Text fontSize="xs" color="fg.subtle" mt={3}>
            Referensi masih berstatus draf dan belum direview ahli. Bahan yang belum punya sumber jelas tidak
            diberi angka masa simpan.
          </Text>
        </Box>
      </Box>
    </VStack>
  )
}

export default ProfilePage
