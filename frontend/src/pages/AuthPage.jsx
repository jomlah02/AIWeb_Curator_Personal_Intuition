import { useState } from 'react'
import { Box, Button, Heading, HStack, Input, Text, VStack } from '@chakra-ui/react'
import Disclaimer from '../components/ui/Disclaimer'
import Label from '../components/ui/Label'
import TextButton from '../components/ui/TextButton'
import { api } from '../lib/api'

const JUDUL = {
  masuk: 'Masuk dulu',
  daftar: 'Buat akun',
  lupa: 'Lupa password',
  reset: 'Password baru',
}

const KETERANGAN = {
  masuk: 'Hasil cek, pengingat, dan riwayatmu disimpan di akun ini, bukan di browser.',
  daftar: 'Hasil cek, pengingat, dan riwayatmu disimpan di akun ini, bukan di browser.',
  lupa: 'Tulis email akunmu. Kami kirim link untuk membuat password baru.',
  reset: 'Buat password baru untuk akunmu, minimal 8 karakter.',
}

const TOMBOL = {
  masuk: 'Masuk →',
  daftar: 'Buat akun →',
  lupa: 'Kirim link reset →',
  reset: 'Simpan password baru →',
}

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

function bacaLinkReset() {
  const parameter = new URLSearchParams(window.location.search)
  return {
    token: parameter.get('reset_token') || '',
    email: parameter.get('email') || '',
  }
}

function AuthPage({ onMasuk, onDaftar }) {
  const linkReset = bacaLinkReset()
  const [mode, setMode] = useState(linkReset.token ? 'reset' : 'masuk')
  const [form, setForm] = useState({ name: '', email: linkReset.email, password: '', password_confirmation: '' })
  const [sibuk, setSibuk] = useState(false)
  const [galat, setGalat] = useState('')
  const [info, setInfo] = useState('')
  const daftar = mode === 'daftar'
  const butuhPasswordBaru = mode === 'daftar' || mode === 'reset'

  const ubah = (kunci, nilai) => {
    setForm({ ...form, [kunci]: nilai })
  }

  const gantiMode = (modeBaru) => {
    setMode(modeBaru)
    setGalat('')
    setInfo('')
  }

  const kirim = async (e) => {
    e.preventDefault()
    setSibuk(true)
    setGalat('')
    setInfo('')
    try {
      if (mode === 'daftar') {
        await onDaftar(form)
        return
      }
      if (mode === 'masuk') {
        await onMasuk(form.email, form.password)
        return
      }
      if (mode === 'lupa') {
        const respon = await api.lupaPassword(form.email)
        setInfo(respon.pesan)
      }
      if (mode === 'reset') {
        const respon = await api.resetPassword({
          token: linkReset.token,
          email: form.email,
          password: form.password,
          password_confirmation: form.password_confirmation,
        })
        window.history.replaceState(null, '', window.location.pathname)
        setForm({ ...form, password: '', password_confirmation: '' })
        setMode('masuk')
        setInfo(respon.pesan)
      }
    } catch (error) {
      setGalat(error.message)
    }
    setSibuk(false)
  }

  return (
    <VStack align="stretch" spacing={8}>
      <Box>
        <Text textStyle="mono" color="fg.muted" mb={4}>
          Curator Personal Intuition
        </Text>
        <Heading as="h1" fontSize={{ base: '40px', sm: '52px' }} lineHeight="0.98" letterSpacing="-0.035em">
          {JUDUL[mode]}
        </Heading>
        <Text color="fg.muted" mt={4} maxW="440px">
          {KETERANGAN[mode]}
        </Text>
      </Box>

      <Label tape tapeAt="30%">
        <VStack as="form" align="stretch" spacing={5} onSubmit={kirim} noValidate>
          {daftar && (
            <Isian id="nama" label="Nama" value={form.name} onChange={(e) => ubah('name', e.target.value)} autoComplete="name" maxLength={100} />
          )}
          <Isian
            id="email"
            label="Email"
            type="email"
            value={form.email}
            onChange={(e) => ubah('email', e.target.value)}
            autoComplete="email"
            isReadOnly={mode === 'reset'}
          />
          {mode !== 'lupa' && (
            <Isian
              id="password"
              label={mode === 'reset' ? 'Password baru' : 'Password'}
              type="password"
              value={form.password}
              onChange={(e) => ubah('password', e.target.value)}
              autoComplete={butuhPasswordBaru ? 'new-password' : 'current-password'}
            />
          )}
          {butuhPasswordBaru && (
            <Isian
              id="password-ulang"
              label="Ulangi password"
              type="password"
              value={form.password_confirmation}
              onChange={(e) => ubah('password_confirmation', e.target.value)}
              autoComplete="new-password"
            />
          )}
          {galat && (
            <Text fontSize="sm" color="status.danger" role="alert">
              {galat}
            </Text>
          )}
          {info && (
            <Text fontSize="sm" color="fg.muted" role="status">
              {info}
            </Text>
          )}
          <Button type="submit" variant="primary" size="lg" isLoading={sibuk} loadingText="Memproses…">
            {TOMBOL[mode]}
          </Button>
        </VStack>
      </Label>

      <HStack spacing={6} justify="space-between" flexWrap="wrap">
        {mode === 'masuk' && <TextButton onClick={() => gantiMode('daftar')}>Belum punya akun? Daftar</TextButton>}
        {mode === 'masuk' && <TextButton onClick={() => gantiMode('lupa')}>Lupa password?</TextButton>}
        {mode !== 'masuk' && <TextButton onClick={() => gantiMode('masuk')}>Kembali ke halaman masuk</TextButton>}
      </HStack>

      <Disclaimer />
    </VStack>
  )
}

export default AuthPage
