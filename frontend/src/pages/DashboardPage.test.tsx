import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { mockFetch } from '../test/mockFetch'
import { renderWithProviders } from '../test/renderWithProviders'
import { DashboardPage } from './DashboardPage'

const SUMMARY = { cabang_terunggah: 2, guide_unik: 1284, total_belanja: 480250000, perlu_dicek: 4 }

const CABANG = {
  items: [
    {
      id: 2,
      nama: 'Cabang Contoh Dua',
      filename: 'contoh-dua.xlsx',
      uploaded_at: '2026-11-03T01:15:00Z',
      guide: 389,
      total_belanja: 131500000,
      catatan: 4,
    },
    {
      id: 1,
      nama: 'Cabang Contoh Satu',
      filename: 'contoh-satu.xlsx',
      uploaded_at: '2026-11-03T00:52:00Z',
      guide: 412,
      total_belanja: 150000000,
      catatan: 0,
    },
  ],
}

const EMPTY_SUMMARY = { cabang_terunggah: 0, guide_unik: 0, total_belanja: 0, perlu_dicek: 0 }

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('DashboardPage', () => {
  it('menampilkan statistik dan daftar cabang', async () => {
    mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: SUMMARY },
      '/api/v1/cabang': { status: 200, body: CABANG },
    })

    renderWithProviders(<DashboardPage />)

    expect(await screen.findByText('1.284')).toBeInTheDocument()
    expect(screen.getByText('480.250.000')).toBeInTheDocument()
    expect(await screen.findByText('2 cabang')).toBeInTheDocument()

    const rows = within(screen.getByRole('table')).getAllByRole('row')
    expect(rows).toHaveLength(3)
    const [, first, second] = rows
    expect(first).toHaveTextContent('Cabang Contoh Dua')
    expect(first).toHaveTextContent('Rp 131.500.000')
    expect(first).toHaveTextContent('Ada catatan · 4')
    expect(first).toHaveTextContent('3 Nov 2026, 09.15')
    expect(second).toHaveTextContent('Selesai')
  })

  it('menampilkan empty state bila belum ada cabang', async () => {
    mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: EMPTY_SUMMARY },
      '/api/v1/cabang': { status: 200, body: { items: [] } },
    })

    renderWithProviders(<DashboardPage />)

    expect(await screen.findByText('Belum ada cabang. Klik Unggah untuk memulai.')).toBeInTheDocument()
    expect(screen.getByText('0 cabang')).toBeInTheDocument()
    expect(screen.queryByRole('table')).not.toBeInTheDocument()
  })

  it('menampilkan pesan error dari server dan dapat mencoba lagi', async () => {
    const fetchMock = mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: SUMMARY },
      '/api/v1/cabang': {
        status: 500,
        body: { detail: 'Terjadi kesalahan pada server.', code: 'KESALAHAN_SERVER' },
      },
    })

    renderWithProviders(<DashboardPage />)

    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('Terjadi kesalahan pada server.')

    await userEvent.click(within(alert).getByRole('button', { name: 'Coba lagi' }))

    const cabangCalls = fetchMock.mock.calls.filter(([input]) => input === '/api/v1/cabang')
    expect(cabangCalls).toHaveLength(2)
  })
})
