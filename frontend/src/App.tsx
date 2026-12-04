import { Navigate, Route, Routes } from 'react-router'
import { AppLayout } from './components/AppLayout'
import { CabangDetailPage } from './pages/cabangDetail/CabangDetailPage'
import { DashboardPage } from './pages/DashboardPage'

export function App() {
  return (
    <AppLayout>
      <Routes>
        <Route index element={<DashboardPage />} />
        <Route path="cabang/:id" element={<CabangDetailPage />} />
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </AppLayout>
  )
}
