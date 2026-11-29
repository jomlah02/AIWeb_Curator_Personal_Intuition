import { useState } from 'react'
import { Box, Button, Collapse, Flex, HStack, Input, Text, VStack } from '@chakra-ui/react'
import { getEstimasi } from '../../constants/status'
import { api } from '../../lib/api'
import { alasanTanpaBatas, batasWaktu } from '../../lib/hasil'
import { formatAgo, formatMoment, formatTimeLeft, toLocalInputValue } from '../../lib/time'
import { RingkasanHasil } from '../check/CheckResult'
import Label from '../ui/Label'
import Stamp from '../ui/Stamp'
import TextButton from '../ui/TextButton'

function Pengingat({ item, now, onSimpan }) {
  const [buka, setBuka] = useState(false)
  const [nilai, setNilai] = useState('')
  const [sibuk, setSibuk] = useState(false)
  const [galat, setGalat] = useState('')
  const [konfirmasiHapus, setKonfirmasiHapus] = useState(false)

  const simpan = async (waktuIso) => {
    setSibuk(true)
    setGalat('')
    try {
      await onSimpan(item.id, waktuIso)
      setBuka(false)
      setNilai('')
      setKonfirmasiHapus(false)
    } catch (error) {
      setGalat(error.message)
    } finally {
      setSibuk(false)
    }
  }

  const simpanBaru = () => {
    const ms = new Date(nilai).getTime()
    if (!Number.isFinite(ms) || ms <= now) {
      setGalat('Pilih waktu di masa mendatang.')
      return
    }
    simpan(new Date(ms).toISOString())
  }

  if (item.ingatkan_pada) {
    const waktu = new Date(item.ingatkan_pada).getTime()
    return (
      <Flex mt={3} align="baseline" gap={3} wrap="wrap">
        <Text fontFamily="mono" fontSize="12px" color={waktu <= now ? 'status.caution' : 'fg.muted'}>
          {waktu <= now ? 'Waktunya dicek lagi' : 'Pengingat'} · {formatMoment(waktu, now)}
        </Text>
        {konfirmasiHapus ? (
          <HStack spacing={3}>
            <TextButton fontSize="10px" color="status.danger" onClick={() => simpan(null)} disabled={sibuk}>
              {sibuk ? 'Menghapus…' : 'Ya, hapus pengingat'}
            </TextButton>
            <TextButton fontSize="10px" onClick={() => setKonfirmasiHapus(false)} disabled={sibuk}>
              Batal
            </TextButton>
          </HStack>
        ) : (
          <TextButton fontSize="10px" onClick={() => setKonfirmasiHapus(true)}>
            Hapus pengingat
          </TextButton>
        )}
        {galat && <Text fontSize="xs" color="status.danger">{galat}</Text>}
      </Flex>
    )
  }

  return (
    <Box mt={3}>
      <TextButton fontSize="11px" onClick={() => setBuka((v) => !v)} aria-expanded={buka}>
        {buka ? '− Batal' : '+ Atur pengingat'}
      </TextButton>
      <Collapse in={buka} animateOpacity>
        <HStack mt={2} spacing={2} align="stretch">
          <Input
            type="datetime-local"
            size="sm"
            fontFamily="mono"
            min={toLocalInputValue(now)}
            value={nilai}
            onChange={(e) => setNilai(e.target.value)}
            aria-label="Waktu pengingat"
          />
          <Button size="sm" onClick={simpanBaru} isLoading={sibuk}>
            Simpan
          </Button>
        </HStack>
      </Collapse>
      {galat && <Text fontSize="xs" color="status.danger" mt={1}>{galat}</Text>}
    </Box>
  )
}

function KulkasItemCard({ item, opsi, now, tilt = 0, tapeAt = '50%', onAturPengingat, onHapus }) {
  const [open, setOpen] = useState(false)
  const [detail, setDetail] = useState(null)
  const [memuatDetail, setMemuatDetail] = useState(false)
  const [galat, setGalat] = useState('')
  const [konfirmasiHapus, setKonfirmasiHapus] = useState(false)
  const [menghapus, setMenghapus] = useState(false)
  const estimasi = getEstimasi(item.estimasi.kode)
  const batas = batasWaktu(item)

  const toggleDetail = async () => {
    const buka = !open
    setOpen(buka)
    if (!buka || detail) return
    setMemuatDetail(true)
    setGalat('')
    try {
      const respon = await api.hasil(item.id)
      setDetail(respon.data)
    } catch (error) {
      setGalat(error.message)
    } finally {
      setMemuatDetail(false)
    }
  }

  const hapus = async () => {
    setMenghapus(true)
    setGalat('')
    try {
      await onHapus(item)
    } catch (error) {
      setGalat(error.message)
      setMenghapus(false)
    }
  }

  return (
    <Label tape tapeAt={tapeAt} tilt={tilt} p={0}>
      <Box px={4} pt={5} pb={4}>
        <Flex justify="space-between" align="start" gap={3}>
          <Text fontFamily="heading" fontSize="22px" fontWeight={600} lineHeight="1.15" noOfLines={2}>
            {item.nama_makanan}
          </Text>
          <Box pt={1}>
            <Stamp status={estimasi.status} label={estimasi.stempel} />
          </Box>
        </Flex>
        <Text fontFamily="mono" fontSize="11px" color="fg.subtle" mt={1}>
          porsi {item.porsi_orang} orang · dicek {formatAgo(new Date(item.dinilai_pada).getTime(), now)}
        </Text>

        {batas !== null ? (
          <Text fontFamily="mono" fontSize="13px" mt={3} color={batas <= now ? 'status.danger' : 'fg'}>
            <Text as="span" fontWeight={600} textTransform="uppercase">
              {formatTimeLeft(batas, now)}
            </Text>
            <Text as="span" color="fg.muted">
              {' '}— {batas <= now ? 'masa simpan habis' : 'basi sekitar'} {formatMoment(batas, now)}
            </Text>
          </Text>
        ) : (
          <Text fontFamily="mono" fontSize="11px" mt={3} color="fg.subtle">
            {alasanTanpaBatas(item)}
          </Text>
        )}

        {item.patogen_terlewati && (
          <Text fontFamily="mono" fontSize="11px" color="status.caution" mt={2}>
            Batas patogen terlewati, lihat detail
          </Text>
        )}

        <Pengingat item={item} now={now} onSimpan={onAturPengingat} />
      </Box>

      <Flex justify="space-between" px={4} py={2.5} borderTop="1.5px dashed" borderColor="border.soft">
        <TextButton fontSize="11px" onClick={toggleDetail} aria-expanded={open}>
          {open ? '− Tutup' : '+ Detail'}
        </TextButton>
        <HStack spacing={4}>
          {konfirmasiHapus ? (
            <HStack spacing={3}>
              <TextButton fontSize="11px" color="status.danger" onClick={hapus} disabled={menghapus}>
                {menghapus ? 'Menghapus…' : 'Ya, hapus'}
              </TextButton>
              <TextButton fontSize="11px" onClick={() => setKonfirmasiHapus(false)}>Batal</TextButton>
            </HStack>
          ) : (
            <TextButton fontSize="11px" onClick={() => setKonfirmasiHapus(true)} aria-label={`Hapus ${item.nama_makanan}`}>
              Hapus
            </TextButton>
          )}
        </HStack>
      </Flex>

      {galat && (
        <Text fontSize="sm" color="status.danger" px={4} pb={3}>
          {galat}
        </Text>
      )}

      <Collapse in={open} animateOpacity>
        <VStack align="stretch" spacing={4} px={4} pb={4} pt={1}>
          {memuatDetail && <Text fontSize="sm" color="fg.muted">Memuat detail…</Text>}
          {detail && (
            <>
              <Box>
                <Text fontWeight={600}>{detail.estimasi.label}</Text>
                <Text fontSize="sm" color="fg.muted" mt={1}>{detail.ringkasan_ai}</Text>
              </Box>
              <RingkasanHasil hasil={detail} opsi={opsi} now={now} />
              <Text fontSize="xs" color="fg.subtle">{detail.disclaimer}</Text>
            </>
          )}
        </VStack>
      </Collapse>
    </Label>
  )
}

export default KulkasItemCard
