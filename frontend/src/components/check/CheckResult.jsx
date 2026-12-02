import { Box, Button, Flex, Heading, Link, Stack, Text, VStack } from '@chakra-ui/react'
import { CEK_PATOGEN_LABELS, HASIL_CEK_LABELS, INDERA_LABELS, getSuhu, getTempat, labelOpsi } from '../../constants/food'
import { getEstimasi } from '../../constants/status'
import { batasKomponen, batasWaktu } from '../../lib/hasil'
import { formatMenit, formatMoment, formatTimeLeft, getDurasiDariMenit } from '../../lib/time'
import Disclaimer from '../ui/Disclaimer'
import Label from '../ui/Label'
import LabelRows from '../ui/LabelRows'
import Stamp from '../ui/Stamp'
import { ActionList, Bagian, DetailLipat, WasteTip } from './ResultDetails'

function teksSisa(hasil, now) {
  const batas = batasWaktu(hasil)
  if (batas === null) {
    if (hasil.estimasi_sisa_umur) return hasil.estimasi_sisa_umur.teks
    return '—'
  }
  return `${formatTimeLeft(batas, now).toLowerCase()} (${formatMoment(batas, now)})`
}

function SisaKomponen({ hasil, menit, now, awalan }) {
  const batas = batasKomponen(hasil, menit)
  if (batas === null) return null
  const lewat = batas <= now
  return (
    <Text as="span" color={lewat ? 'status.caution' : 'fg'} fontWeight={600}>
      {' · '}
      {awalan} {formatTimeLeft(batas, now).toLowerCase()}
    </Text>
  )
}

function teksLama(input) {
  const durasi = getDurasiDariMenit(input.waktu_menit)
  if (durasi) return durasi.label
  return formatMenit(input.waktu_menit)
}

function barisLabel(hasil, now) {
  const suhu = getSuhu(hasil.input.suhu)
  const tempat = getTempat(hasil.input.tempat_simpan)
  const baris = [
    ['Simpan', `${suhu ? suhu.label : hasil.input.suhu}, ${tempat ? tempat.label.toLowerCase() : ''}`],
    ['Lama', teksLama(hasil.input)],
    ['Sisa', teksSisa(hasil, now)],
    ['Dicek', formatMoment(new Date(hasil.dinilai_pada).getTime(), now)],
  ]
  if (hasil.ingatkan_pada) {
    baris.push(['Pengingat', formatMoment(new Date(hasil.ingatkan_pada).getTime(), now)])
  }
  return baris
}

function KartuPatogen({ hasil, opsi }) {
  const risiko = hasil.risiko_patogen
  const terlewati = Boolean(risiko && risiko.terlewati)
  let warna = 'border.soft'
  if (terlewati) warna = 'status.caution'

  return (
    <Box p={4} border="1.5px solid" borderColor={warna} borderRadius="label">
      {terlewati && (
        <Box mb={3}>
          <Text textStyle="mono" color="status.caution" mb={1}>
            Batas patogen terlewati
          </Text>
          <Text fontSize="sm">{risiko.teks}</Text>
          <VStack as="ul" align="stretch" spacing={1} mt={2} pl={4} fontSize="sm" color="fg.muted">
            {risiko.komponen.map((item, indeks) => (
              <Text as="li" key={`${item.nama}-${indeks}`}>
                {labelOpsi(opsi, 'nama', item.nama)}: batas {formatMenit(item.batas_menit)} untuk makanan {labelOpsi(opsi, 'kondisi', item.kondisi).toLowerCase()}
              </Text>
            ))}
          </VStack>
        </Box>
      )}
      <Text textStyle="mono" color="fg.muted" mb={1}>
        Yang tidak bisa dideteksi
      </Text>
      <Text fontSize="sm" color="fg.muted">{hasil.peringatan_patogen}</Text>
    </Box>
  )
}

export function RingkasanHasil({ hasil, opsi, now }) {
  return (
    <>
      <Bagian judul="Komponen">
        <VStack align="stretch" spacing={0}>
          {hasil.komponen.map((item, indeks) => (
            <Box key={`${item.nama}-${indeks}`} py={3} borderTop={indeks === 0 ? 'none' : '1px dashed'} borderColor="border.soft">
              <Flex justify="space-between" gap={3} align="baseline">
                <Text fontWeight={600}>{labelOpsi(opsi, 'nama', item.nama)}</Text>
                <Text fontFamily="mono" fontSize="11px" color={item.hasil_cek === 'melewati_batas' ? 'status.caution' : 'fg.subtle'} textAlign="right">
                  {HASIL_CEK_LABELS[item.hasil_cek]}
                </Text>
              </Flex>
              <Text fontSize="sm" color="fg.muted">
                {labelOpsi(opsi, 'kondisi', item.kondisi)} · {labelOpsi(opsi, 'teknik', item.teknik)}
                {item.batas_menit !== null && ` · masa simpan ${formatMenit(item.batas_menit)}`}
                <SisaKomponen hasil={hasil} menit={item.batas_menit} now={now} awalan="basi:" />
              </Text>
              {item.cek_patogen && (
                <Text fontFamily="mono" fontSize="11px" color={item.cek_patogen === 'melewati_batas' ? 'status.caution' : 'fg.subtle'}>
                  {CEK_PATOGEN_LABELS[item.cek_patogen]}
                  {item.batas_patogen_menit !== null && ` · ${formatMenit(item.batas_patogen_menit)}`}
                  <SisaKomponen hasil={hasil} menit={item.batas_patogen_menit} now={now} awalan="patogen:" />
                </Text>
              )}
            </Box>
          ))}
        </VStack>
      </Bagian>

      {hasil.rekomendasi_penyimpanan.length > 0 && (
        <Bagian judul="Rekomendasi penyimpanan">
          <ActionList actions={hasil.rekomendasi_penyimpanan} />
        </Bagian>
      )}
    </>
  )
}

function CheckResult({ hasil, opsi, now, onNewCheck, onOpenKulkas }) {
  const estimasi = getEstimasi(hasil.estimasi.kode)
  const batasRuang = hasil.perbandingan_penyimpanan.batas.find((b) => b.suhu === 'ruang')
  const batasDingin = hasil.perbandingan_penyimpanan.batas.find((b) => b.suhu === 'dingin')

  return (
    <VStack align="stretch" spacing={8} pt={3}>
      <Label tape tapeAt="38%" p={{ base: 5, sm: 7 }} animation="labelIn 0.4s ease-out both">
        <Text textStyle="mono" color="fg.muted" pt={1}>
          {hasil.nama_makanan} · porsi {hasil.porsi_orang} orang
        </Text>

        <Heading as="h1" fontSize={{ base: '30px', sm: '38px' }} lineHeight="1.05" mt={3}>
          {hasil.estimasi.label}
        </Heading>

        <Box mt={5}>
          <Stamp status={estimasi.status} label={estimasi.stempel} size="lg" animate />
        </Box>

        <Text mt={5} color="fg.muted">
          {hasil.ringkasan_ai}
        </Text>

        <Box mt={5} pt={4} borderTop="1.5px dashed" borderColor="border.soft">
          <LabelRows rows={barisLabel(hasil, now)} />
        </Box>
      </Label>

      {hasil.tempat && !hasil.tempat.lazim && (
        <Box p={4} border="1.5px solid" borderColor="status.danger" borderRadius="label">
          <Text textStyle="mono" color="status.danger" mb={1}>
            Tempat simpan tidak lazim
          </Text>
          <Text fontSize="sm">{hasil.tempat.alasan}</Text>
        </Box>
      )}

      <KartuPatogen hasil={hasil} opsi={opsi} />

      <RingkasanHasil hasil={hasil} opsi={opsi} now={now} />

      {hasil.saran_pemanfaatan && hasil.saran_pemanfaatan.length > 0 && (
        <WasteTip judul="Manfaatkan selain dimakan">
          <VStack as="ul" align="stretch" spacing={2} pl={4}>
            {hasil.saran_pemanfaatan.map((saran) => (
              <Text as="li" key={saran}>
                {saran}
              </Text>
            ))}
          </VStack>
        </WasteTip>
      )}

      {hasil.ide_olah_ulang.length > 0 && (
        <WasteTip>
          <VStack as="ul" align="stretch" spacing={2} pl={4}>
            {hasil.ide_olah_ulang.map((ide) => (
              <Text as="li" key={ide}>
                {ide}
              </Text>
            ))}
          </VStack>
        </WasteTip>
      )}

      {hasil.saran_donasi && (
        <WasteTip judul="Saran donasi">
          <Text>
            Porsinya cukup untuk lebih dari satu orang. Jika ingin berbagi, jaga tetap dingin di perjalanan dan
            beri tahu kapan makanan dimasak.
          </Text>
        </WasteTip>
      )}

      <DetailLipat>
        <Box>
          <Text fontWeight={600} color="fg">AI dan pengamatanmu</Text>
          <Text>Foto: {hasil.perbandingan.ai}</Text>
          {hasil.perbandingan.curator.length > 0 && (
            <VStack as="ul" align="stretch" spacing={1} mt={2} pl={4}>
              {hasil.perbandingan.curator.map((item) => (
                <Text as="li" key={item.nomor}>
                  {INDERA_LABELS[item.indera]}: {item.jawaban}
                </Text>
              ))}
            </VStack>
          )}
          {hasil.perbandingan.catatan && <Text mt={2}>{hasil.perbandingan.catatan}</Text>}
        </Box>

        {hasil.ketidaksesuaian.length > 0 && (
          <Box>
            <Text fontWeight={600} color="status.caution">Ketidaksesuaian</Text>
            <VStack as="ul" align="stretch" spacing={1} pl={4}>
              {hasil.ketidaksesuaian.map((teks) => (
                <Text as="li" key={teks}>{teks}</Text>
              ))}
            </VStack>
          </Box>
        )}

        {hasil.risiko_umum.length > 0 && (
          <Box>
            <Text fontWeight={600} color="fg">Risiko umum</Text>
            <VStack as="ul" align="stretch" spacing={1} pl={4}>
              {hasil.risiko_umum.map((teks) => (
                <Text as="li" key={teks}>{teks}</Text>
              ))}
            </VStack>
          </Box>
        )}

        <Box>
          <Text fontWeight={600} color="fg">Penyimpanan sesuai dan tidak sesuai</Text>
          {batasRuang && batasRuang.batas_menit !== null && (
            <Text>Batas di suhu ruang: {formatMenit(batasRuang.batas_menit)}</Text>
          )}
          {batasDingin && batasDingin.batas_menit !== null && (
            <Text>Batas di kulkas: {formatMenit(batasDingin.batas_menit)}</Text>
          )}
          {hasil.perbandingan_penyimpanan.sesuai_rekomendasi && (
            <Text mt={1}>Sesuai rekomendasi: {hasil.perbandingan_penyimpanan.sesuai_rekomendasi}</Text>
          )}
          {hasil.perbandingan_penyimpanan.tidak_sesuai && (
            <Text>Tidak sesuai: {hasil.perbandingan_penyimpanan.tidak_sesuai}</Text>
          )}
        </Box>

        {hasil.informasi_gizi && (
          <Box>
            <Text fontWeight={600} color="fg">Informasi gizi umum</Text>
            <Text>{hasil.informasi_gizi}</Text>
          </Box>
        )}

        {hasil.sumber.length > 0 && (
          <Box>
            <Text fontWeight={600} color="fg">Sumber referensi</Text>
            <VStack as="ul" align="stretch" spacing={1} pl={4}>
              {hasil.sumber.map((sumber) => (
                <Text as="li" key={sumber.id}>
                  <Link href={sumber.url} isExternal textDecoration="underline">
                    {sumber.lembaga}: {sumber.judul}
                  </Link>
                </Text>
              ))}
            </VStack>
            <Text fontSize="xs" color="fg.subtle" mt={1}>
              Referensi masih berstatus draf dan belum direview ahli.
            </Text>
          </Box>
        )}
      </DetailLipat>

      <Box pt={2}>
        <Text fontSize="sm" color="fg.muted" mb={3}>
          Hasil ini sudah tersimpan di Kulkas saya.
          {hasil.ingatkan_pada && ' Pengingat diatur otomatis ke batas waktu terdekat, dan bisa kamu ubah di sana.'}
        </Text>
        <Stack direction={{ base: 'column', sm: 'row' }} spacing={2}>
          <Button variant="primary" size="lg" flex="1" onClick={onNewCheck}>
            Cek makanan lain
          </Button>
          <Button size="lg" flex="1" onClick={onOpenKulkas}>
            Lihat Kulkas saya
          </Button>
        </Stack>
      </Box>

      <Disclaimer />
    </VStack>
  )
}

export default CheckResult
