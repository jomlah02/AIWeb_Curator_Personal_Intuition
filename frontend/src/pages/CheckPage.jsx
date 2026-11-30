import { Box, Button, Flex, HStack, Heading, Text, VStack } from '@chakra-ui/react'
import { useEffect } from 'react'
import AnswerSummary from '../components/check/AnswerSummary'
import CheckResult from '../components/check/CheckResult'
import StepExtras from '../components/check/StepExtras'
import StepFood from '../components/check/StepFood'
import StepIdentitas from '../components/check/StepIdentitas'
import StepPertanyaan from '../components/check/StepPertanyaan'
import StepStorage from '../components/check/StepStorage'
import StepTime from '../components/check/StepTime'
import Disclaimer from '../components/ui/Disclaimer'
import Label from '../components/ui/Label'
import TextButton from '../components/ui/TextButton'
import { TAHAP } from '../hooks/useCheckWizard'
import { useNow } from '../hooks/useNow'

const STEP_COMPONENTS = {
  food: StepFood,
  time: StepTime,
  storage: StepStorage,
  extras: StepExtras,
}

const pad = (n) => String(n).padStart(2, '0')

function Pesan({ warna, children }) {
  return (
    <Text fontSize="sm" color={warna} role="alert">
      {children}
    </Text>
  )
}

function KotakAiGagal({ aiGagal, sibuk, onCobaLagi, onBatal }) {
  return (
    <Box p={4} border="1.5px dashed" borderColor="status.caution" borderRadius="label">
      <Text textStyle="mono" color="status.caution" mb={1}>
        Tidak bisa dinilai
      </Text>
      <Text fontSize="sm">{aiGagal.saran}</Text>
      <HStack spacing={3} mt={3}>
        {aiGagal.bisa_coba_lagi && onCobaLagi && (
          <Button size="sm" onClick={onCobaLagi} isLoading={sibuk}>
            Coba lagi
          </Button>
        )}
        {onBatal && (
          <Button size="sm" variant="ghost" onClick={onBatal} isDisabled={sibuk}>
            Batalkan sesi
          </Button>
        )}
      </HStack>
    </Box>
  )
}

function MenungguAnalisa({ wizard }) {
  return (
    <Label tape>
      <Text textStyle="mono" color="fg.muted">
        Sesi tersimpan
      </Text>
      <Heading as="h2" fontSize={{ base: '24px', sm: '28px' }} lineHeight="1.15" mt={2}>
        Foto dan data penyimpanan sudah terkirim
      </Heading>
      <Text color="fg.muted" mt={3}>
        Lanjutkan untuk meminta AI mengenali makanan dan komponennya.
      </Text>
      <Button variant="primary" size="lg" w="100%" mt={6} onClick={wizard.mulaiAnalisa} isLoading={wizard.sibuk} loadingText="Menganalisis…">
        Mulai analisis AI →
      </Button>
    </Label>
  )
}

function CheckPage({ wizard, onNewCheck, onNavigate }) {
  const now = useNow()

  useEffect(() => {
    if (!wizard.galat && !wizard.aiGagal) return
    const kotak = document.getElementById('kotak-galat')
    if (kotak) kotak.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }, [wizard.galat, wizard.aiGagal])

  if (wizard.phase === 'memuat') {
    return <Text color="fg.muted">Memuat sesi…</Text>
  }

  if (wizard.phase === 'hasil' && wizard.data) {
    return (
      <CheckResult
        hasil={wizard.data}
        opsi={wizard.opsi}
        now={now}
        onNewCheck={onNewCheck}
        onOpenKulkas={() => onNavigate('kulkas')}
      />
    )
  }

  const total = TAHAP.length
  const StepComponent = STEP_COMPONENTS[wizard.stepName]

  const ulang = () => {
    if (wizard.sedangBerjalan) {
      if (!window.confirm('Batalkan sesi ini? Foto dan jawabannya akan dihapus.')) return
      wizard.batalkanSesi()
      return
    }
    onNewCheck()
  }

  return (
    <VStack align="stretch" spacing={6}>
      <Box>
        <Flex align="center" justify="space-between" mb={3} minH="20px">
          {wizard.isForm && wizard.step > 0 ? (
            <Button size="sm" onClick={wizard.back} borderWidth="2px" borderColor="fg">
              ← Kembali
            </Button>
          ) : (
            <Text textStyle="mono" color="fg.muted">
              {wizard.isForm ? 'Cek baru' : 'Sesi berjalan'}
            </Text>
          )}
          <HStack spacing={4}>
            {wizard.hasProgress && <TextButton onClick={ulang}>Ulang dari awal</TextButton>}
            <Text fontFamily="mono" fontSize="xs" color="fg">
              {pad(wizard.tahapAktif + 1)}/{pad(total)}
            </Text>
          </HStack>
        </Flex>
        <HStack spacing={1} aria-label={`Langkah ${wizard.tahapAktif + 1} dari ${total}`} role="img">
          {TAHAP.map((tahap, index) => (
            <Box
              key={tahap}
              flex="1"
              h="4px"
              bg={index <= wizard.tahapAktif ? 'fg' : 'border.soft'}
              transition="background-color 0.25s ease"
            />
          ))}
        </HStack>
      </Box>

      {wizard.isForm && (
        <AnswerSummary answers={wizard.answers} currentStep={wizard.step} onEdit={wizard.goTo} now={now} />
      )}

      {wizard.info && <Pesan warna="fg.muted">{wizard.info}</Pesan>}

      <Box id="kotak-galat" scrollMarginTop="80px">
        {wizard.galat && <Pesan warna="status.danger">{wizard.galat}</Pesan>}
        {wizard.aiGagal && (
          <KotakAiGagal
            aiGagal={wizard.aiGagal}
            sibuk={wizard.sibuk}
            onCobaLagi={wizard.phase === 'analisa' ? wizard.mulaiAnalisa : null}
            onBatal={wizard.sesiId ? wizard.batalkanSesi : null}
          />
        )}
      </Box>

      <Box key={`${wizard.phase}-${wizard.step}`} animation="stepIn 0.26s ease-out both">
        {wizard.isForm && (
          <StepComponent
            answers={wizard.answers}
            update={wizard.update}
            next={wizard.next}
            advance={wizard.advance}
            submit={wizard.kirimInput}
            sibuk={wizard.sibuk}
            tanyaPanas={wizard.tanyaPanas}
            jawabPanas={wizard.jawabPanas}
            batalTanyaPanas={wizard.batalTanyaPanas}
            now={now}
          />
        )}

        {wizard.phase === 'analisa' && <MenungguAnalisa wizard={wizard} />}

        {wizard.phase === 'identitas' && wizard.data && (
          <StepIdentitas
            key={`${wizard.data.nama_makanan}-${wizard.data.sisa_koreksi}`}
            data={wizard.data}
            opsi={wizard.opsi}
            sibuk={wizard.sibuk}
            onKoreksi={wizard.koreksi}
            onKonfirmasi={wizard.konfirmasi}
            onHentikan={wizard.batalkanSesi}
          />
        )}

        {wizard.phase === 'pertanyaan' && wizard.data && (
          <StepPertanyaan
            key={wizard.data.sesi_id}
            data={wizard.data}
            opsi={wizard.opsi}
            sibuk={wizard.sibuk}
            onKirim={wizard.kirimJawaban}
          />
        )}
      </Box>

      <Disclaimer />
    </VStack>
  )
}

export default CheckPage
