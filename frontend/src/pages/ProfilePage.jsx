import { useState } from 'react'
import { Box, Button, Flex, Heading, Switch, Text, VStack, useColorMode } from '@chakra-ui/react'
import Label from '../components/ui/Label'
import LabelRows from '../components/ui/LabelRows'

function ProfilePage({ user, jumlahHasil, onKeluar }) {
  const { colorMode, toggleColorMode } = useColorMode()
  const [keluar, setKeluar] = useState(false)

  const handleKeluar = async () => {
    setKeluar(true)
    await onKeluar()
  }

  return (
    <VStack align="stretch" spacing={9}>
      <Heading as="h1" fontSize={{ base: '34px', sm: '42px' }} lineHeight="1.05">
        Profil
      </Heading>

      <Box>
        <Text textStyle="mono" color="fg.muted" mb={3}>
          Akun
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
        <Flex as="label" htmlFor="dark-mode" align="center" justify="space-between" gap={4} py={4} cursor="pointer">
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
          Data
        </Text>
        <Text color="fg.muted">
          {jumlahHasil} hasil tersimpan di akunmu. Foto hanya dikirim ke Google Gemini untuk dianalisis, disimpan
          privat di server, dan ikut terhapus saat sesinya dihapus.
        </Text>
        <Button size="sm" mt={4} onClick={handleKeluar} isLoading={keluar}>
          Keluar
        </Button>
      </Box>

      <Label tape tapeAt="20%" tilt={0.6}>
        <Text textStyle="mono" color="fg.muted" mb={2}>
          Tentang CuPI
        </Text>
        <Text fontFamily="heading" fontSize="lg" lineHeight="1.5">
          CuPI memperkirakan kondisi makanan dari foto, cara simpan, dan batas waktu dari referensi USDA, WHO, dan
          Food Standards Scotland, lalu digabung dengan pengamatan inderamu.
        </Text>
        <Text fontSize="sm" color="fg.muted" mt={3}>
          Ini estimasi, bukan vonis keamanan dan bukan pengganti uji laboratorium.
        </Text>
      </Label>
    </VStack>
  )
}

export default ProfilePage
