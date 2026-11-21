import { useState } from 'react'
import { Box, Button, Heading, Input, Text, VStack } from '@chakra-ui/react'
import Disclaimer from '../components/ui/Disclaimer'
import Label from '../components/ui/Label'
import TextButton from '../components/ui/TextButton'

function Isian({ id, label, ...props }) {
  return (
    <Box>
      <Text as="label" htmlFor={id} textStyle="mono" color="fg.muted" display="block" mb={2}>
        {label}
      </Text>
      <Input id={id} size="lg" {...props} />
    </Box>
  )
}

function AuthPage({ onMasuk, onDaftar }) {
  const [mode, setMode] = useState('masuk')
  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' })
  const [sibuk, setSibuk] = useState(false)
  const [galat, setGalat] = useState('')
  const daftar = mode === 'daftar'

  const ubah = (kunci) => (e) => setForm((prev) => ({ ...prev, [kunci]: e.target.value }))

  const kirim = async (e) => {
    e.preventDefault()
    setSibuk(true)
    setGalat('')
    try {
      if (daftar) {
        await onDaftar(form)
      } else {
        await onMasuk(form.email, form.password)
      }
    } catch (error) {
      setGalat(error.message)
      setSibuk(false)
    }
  }

  const gantiMode = () => {
    setMode(daftar ? 'masuk' : 'daftar')
    setGalat('')
  }

  return (
    <VStack align="stretch" spacing={8}>
      <Box>
        <Text textStyle="mono" color="fg.muted" mb={4}>
          Curator Personal Intuition
        </Text>
        <Heading as="h1" fontSize={{ base: '40px', sm: '52px' }} lineHeight="0.98" letterSpacing="-0.035em">
          {daftar ? 'Buat akun' : 'Masuk dulu'}
        </Heading>
        <Text color="fg.muted" mt={4} maxW="440px">
          Hasil cek, pengingat, dan riwayatmu disimpan di akun ini, bukan di browser.
        </Text>
      </Box>

      <Label tape tapeAt="30%">
        <VStack as="form" align="stretch" spacing={5} onSubmit={kirim} noValidate>
          {daftar && (
            <Isian id="nama" label="Nama" value={form.name} onChange={ubah('name')} autoComplete="name" maxLength={100} />
          )}
          <Isian id="email" label="Email" type="email" value={form.email} onChange={ubah('email')} autoComplete="email" />
          <Isian
            id="password"
            label="Password"
            type="password"
            value={form.password}
            onChange={ubah('password')}
            autoComplete={daftar ? 'new-password' : 'current-password'}
          />
          {daftar && (
            <Isian
              id="password-ulang"
              label="Ulangi password"
              type="password"
              value={form.password_confirmation}
              onChange={ubah('password_confirmation')}
              autoComplete="new-password"
            />
          )}
          {galat && (
            <Text fontSize="sm" color="status.danger" role="alert">
              {galat}
            </Text>
          )}
          <Button type="submit" variant="primary" size="lg" isLoading={sibuk} loadingText={daftar ? 'Membuat akun…' : 'Masuk…'}>
            {daftar ? 'Buat akun →' : 'Masuk →'}
          </Button>
        </VStack>
      </Label>

      <TextButton onClick={gantiMode} alignSelf="flex-start">
        {daftar ? 'Sudah punya akun? Masuk' : 'Belum punya akun? Daftar'}
      </TextButton>

      <Disclaimer />
    </VStack>
  )
}

export default AuthPage
