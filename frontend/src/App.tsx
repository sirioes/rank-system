import { Navigate, Route, Routes } from 'react-router'
import { AppLayout } from './components/AppLayout'
import { DashboardPage } from './pages/DashboardPage'

export function App() {
  return (
    <AppLayout>
      <Routes>
        <Route index element={<DashboardPage />} />
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </AppLayout>
  )
}
