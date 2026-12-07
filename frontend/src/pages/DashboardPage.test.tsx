import { screen, waitFor, within } from '@testing-library/react'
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
    expect(first).toHaveTextContent('Ada invalid data · 4')
    expect(first).toHaveTextContent('3 Nov 2026, 09.15')
    expect(second).toHaveTextContent('Selesai')
    expect(screen.getByRole('link', { name: 'Detail Cabang Contoh Dua' })).toHaveAttribute('href', '/cabang/2')
    expect(screen.getByRole('button', { name: 'Unduh rekap Cabang Contoh Dua' })).toBeEnabled()
    expect(screen.getByRole('button', { name: 'Gabung' })).toBeEnabled()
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
    expect(screen.getByRole('button', { name: 'Gabung' })).toBeDisabled()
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

    const cabangCalls = fetchMock.mock.calls.filter(([input, init]) => input === '/api/v1/cabang' && init?.method === undefined)
    expect(cabangCalls).toHaveLength(2)
  })
})

describe('DashboardPage unggah', () => {
  it('menampilkan toast sukses dan peringatan setelah unggah', async () => {
    mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: EMPTY_SUMMARY },
      '/api/v1/cabang': { status: 200, body: { items: [] } },
      'POST /api/v1/cabang': {
        status: 201,
        body: {
          ...CABANG.items[1],
          belanja_tertinggi: 750000,
          rows_ok: 3,
          rows_skipped: 0,
          peringatan: "File ini identik dengan cabang 'Cabang Contoh Dua'.",
        },
      },
    })
    const user = userEvent.setup()
    renderWithProviders(<DashboardPage />)

    const [headerButton] = await screen.findAllByRole('button', { name: 'Unggah' })
    if (headerButton === undefined) {
      throw new Error('Tombol Unggah tidak ditemukan')
    }
    await user.click(headerButton)
    await user.upload(screen.getByLabelText(/Seret file ke sini/), new File(['isi'], 'contoh-satu.xlsx'))
    await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Unggah' }))

    expect(await screen.findByText("Cabang 'Cabang Contoh Satu' berhasil diunggah.")).toBeInTheDocument()
    expect(screen.getByText("File ini identik dengan cabang 'Cabang Contoh Dua'.")).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('menampilkan tombol Unggah di empty state', async () => {
    mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: EMPTY_SUMMARY },
      '/api/v1/cabang': { status: 200, body: { items: [] } },
    })
    renderWithProviders(<DashboardPage />)

    await screen.findByText('Belum ada cabang. Klik Unggah untuk memulai.')

    expect(screen.getAllByRole('button', { name: 'Unggah' })).toHaveLength(2)
  })

  it('menghapus cabang dari baris tabel', async () => {
    const fetchMock = mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: SUMMARY },
      '/api/v1/cabang': { status: 200, body: CABANG },
      '/api/v1/cabang/2': { status: 200, body: { ...CABANG.items[0], rows_ok: 2130 } },
      'DELETE /api/v1/cabang/2': { status: 204, body: null },
    })
    renderWithProviders(<DashboardPage />)

    await userEvent.click(await screen.findByRole('button', { name: 'Hapus Cabang Contoh Dua' }))
    const dialog = screen.getByRole('dialog', { name: "Hapus cabang 'Cabang Contoh Dua'?" })
    expect(await within(dialog).findByText(/389 guide dan 2.130 baris data/)).toBeInTheDocument()
    fetchMock.mockClear()
    await userEvent.click(within(dialog).getByRole('button', { name: 'Hapus' }))

    expect(await screen.findByText("Cabang 'Cabang Contoh Dua' berhasil dihapus.")).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    await waitFor(() => {
      expect(fetchMock).toHaveBeenCalledWith('/api/v1/cabang', expect.anything())
    })
    expect(fetchMock).toHaveBeenCalledWith('/api/v1/dashboard/summary', expect.anything())
  })

  it('membersihkan seluruh data setelah konfirmasi', async () => {
    const fetchMock = mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: SUMMARY },
      '/api/v1/cabang': { status: 200, body: CABANG },
      'POST /api/v1/admin/bersihkan-data': { status: 200, body: { cabang_dihapus: 2, baris_dihapus: 801 } },
    })
    renderWithProviders(<DashboardPage />)

    await screen.findByText('2 cabang')
    await userEvent.click(screen.getByRole('button', { name: 'Bersihkan Data' }))
    const dialog = screen.getByRole('dialog', { name: 'Bersihkan seluruh data?' })
    expect(within(dialog).getByText(/^2 cabang dan seluruh barisnya/)).toBeInTheDocument()
    await userEvent.type(within(dialog).getByRole('textbox'), 'HAPUS SEMUA')
    fetchMock.mockClear()
    await userEvent.click(within(dialog).getByRole('button', { name: 'HAPUS SEMUA' }))

    expect(await screen.findByText('Data berhasil dibersihkan.')).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    await waitFor(() => {
      expect(fetchMock).toHaveBeenCalledWith('/api/v1/cabang', expect.anything())
    })
  })

  it('mengaktifkan Bersihkan Data dari daftar cabang walau ringkasan gagal dimuat', async () => {
    mockFetch({
      '/api/v1/dashboard/summary': { status: 500, body: { detail: 'Terjadi kesalahan pada server.', code: 'KESALAHAN_SERVER' } },
      '/api/v1/cabang': { status: 200, body: CABANG },
    })
    renderWithProviders(<DashboardPage />)

    await screen.findByText('2 cabang')
    expect(screen.getByRole('button', { name: 'Bersihkan Data' })).toBeEnabled()
  })

  it('menonaktifkan Bersihkan Data bila belum ada cabang', async () => {
    mockFetch({
      '/api/v1/dashboard/summary': { status: 200, body: EMPTY_SUMMARY },
      '/api/v1/cabang': { status: 200, body: { items: [] } },
    })
    renderWithProviders(<DashboardPage />)

    expect(screen.getByRole('button', { name: 'Bersihkan Data' })).toBeDisabled()
    await screen.findByText('0 cabang')
    expect(screen.getByRole('button', { name: 'Bersihkan Data' })).toBeDisabled()
  })
})
