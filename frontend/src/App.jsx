import { useState } from 'react'
import { Text } from '@chakra-ui/react'
import AppShell from './components/layout/AppShell'
import AuthPage from './pages/AuthPage'
import CheckPage from './pages/CheckPage'
import HomePage from './pages/HomePage'
import KulkasPage from './pages/KulkasPage'
import ProfilePage from './pages/ProfilePage'
import { useAuth } from './hooks/useAuth'
import { useCheckWizard } from './hooks/useCheckWizard'
import { useRiwayat } from './hooks/useRiwayat'

function AppMasuk({ user, onKeluar }) {
  const [activeNav, setActiveNav] = useState('home')
  const riwayat = useRiwayat()
  const wizard = useCheckWizard({ onSelesai: riwayat.muatUlang })

  const navigate = (id) => {
    if (id === 'check' && (wizard.isResult || wizard.phase === 'ditolak')) wizard.reset()
    setActiveNav(id)
    window.scrollTo({ top: 0 })
  }

  const startNewCheck = () => {
    if (!wizard.sedangBerjalan) wizard.reset()
    setActiveNav('check')
    window.scrollTo({ top: 0 })
  }

  return (
    <AppShell activeNav={activeNav} onNavigate={navigate} badges={{ kulkas: riwayat.items.length }}>
      {activeNav === 'home' && (
        <HomePage
          user={user}
          riwayat={riwayat}
          wizardInProgress={wizard.hasProgress && !wizard.isResult}
          onNewCheck={startNewCheck}
          onContinueCheck={() => navigate('check')}
          onNavigate={navigate}
        />
      )}

      {activeNav === 'check' && <CheckPage wizard={wizard} onNewCheck={startNewCheck} onNavigate={navigate} />}

      {activeNav === 'kulkas' && <KulkasPage riwayat={riwayat} opsi={wizard.opsi} onNewCheck={startNewCheck} />}

      {activeNav === 'profile' && (
        <ProfilePage user={user} jumlahHasil={riwayat.items.length} onKeluar={onKeluar} />
      )}
    </AppShell>
  )
}

function App() {
  const auth = useAuth()

  if (auth.memuat) {
    return (
      <AppShell hideNav activeNav="" onNavigate={() => {}}>
        <Text color="fg.muted">Memuat…</Text>
      </AppShell>
    )
  }

  if (!auth.user) {
    return (
      <AppShell hideNav activeNav="" onNavigate={() => {}}>
        <AuthPage onMasuk={auth.masuk} onDaftar={auth.daftar} />
      </AppShell>
    )
  }

  return <AppMasuk key={auth.user.id} user={auth.user} onKeluar={auth.keluar} />
}

export default App
