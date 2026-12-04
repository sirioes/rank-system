import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { mockFetch } from '../test/mockFetch'
import { renderWithProviders } from '../test/renderWithProviders'
import { type CabangTarget, HapusCabangDialog } from './HapusCabangDialog'

const CABANG: CabangTarget = { id: 3, nama: 'Cabang Contoh', guide: 1284 }

const DETAIL = {
  ...CABANG,
  filename: 'contoh.xlsx',
  uploaded_at: '2026-11-03T00:31:00Z',
  total_belanja: 150000000,
  catatan: 4,
  belanja_tertinggi: 15250000,
  guide_teratas: null,
  rows_ok: 2130,
  rows_skipped: 2,
  peringatan: null,
}

const DETAIL_URL = '/api/v1/cabang/3'
const SERVER_ERROR = { detail: 'Terjadi kesalahan pada server.', code: 'KESALAHAN_SERVER' }
const DELETE_KEY = `DELETE ${DETAIL_URL}`

function renderDialog() {
  const onClose = vi.fn()
  const onDeleted = vi.fn()
  renderWithProviders(<HapusCabangDialog cabang={CABANG} onClose={onClose} onDeleted={onDeleted} />)

  return { onClose, onDeleted }
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('HapusCabangDialog', () => {
  it('menampilkan nama, jumlah guide, dan jumlah baris', async () => {
    mockFetch({ [DETAIL_URL]: { status: 200, body: DETAIL } })

    renderDialog()

    expect(screen.getByRole('heading', { name: "Hapus cabang 'Cabang Contoh'?" })).toBeInTheDocument()
    expect(
      await screen.findByText('1.284 guide dan 2.130 baris data akan dihapus permanen dan tidak dapat dikembalikan.'),
    ).toBeInTheDocument()
  })

  it('dapat memuat ulang jumlah baris yang gagal dimuat', async () => {
    const fetchMock = mockFetch({ [DETAIL_URL]: { status: 500, body: SERVER_ERROR } })

    renderDialog()

    expect(
      await screen.findByText('1.284 guide dan seluruh baris data akan dihapus permanen dan tidak dapat dikembalikan.'),
    ).toBeInTheDocument()
    expect(screen.getByText('Jumlah baris tidak dapat dimuat.')).toBeInTheDocument()

    mockFetch({ [DETAIL_URL]: { status: 200, body: DETAIL } })
    await userEvent.click(screen.getByRole('button', { name: 'Coba lagi' }))

    expect(await screen.findByText(/^1\.284 guide dan 2\.130 baris data/)).toBeInTheDocument()
    expect(screen.queryByText('Jumlah baris tidak dapat dimuat.')).not.toBeInTheDocument()
    expect(fetchMock).toHaveBeenCalledTimes(1)
  })

  it('memakai jumlah baris yang sudah diketahui tanpa request', () => {
    const fetchMock = mockFetch({})

    renderWithProviders(<HapusCabangDialog cabang={{ ...CABANG, rows_ok: 7 }} onClose={vi.fn()} onDeleted={vi.fn()} />)

    expect(screen.getByText(/^1\.284 guide dan 7 baris data/)).toBeInTheDocument()
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('menghapus cabang lalu menutup dialog', async () => {
    const fetchMock = mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [DELETE_KEY]: { status: 204, body: null },
    })
    const { onClose, onDeleted } = renderDialog()

    await userEvent.click(screen.getByRole('button', { name: 'Hapus' }))

    await waitFor(() => {
      expect(onDeleted).toHaveBeenCalledWith(CABANG)
    })
    expect(onClose).toHaveBeenCalled()
    expect(fetchMock).toHaveBeenCalledWith(DETAIL_URL, expect.objectContaining({ method: 'DELETE' }))
  })

  it('menganggap cabang yang sudah tidak ada sebagai terhapus', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [DELETE_KEY]: { status: 404, body: { detail: 'Cabang tidak ditemukan.', code: 'CABANG_TIDAK_DITEMUKAN' } },
    })
    const { onClose, onDeleted } = renderDialog()

    await userEvent.click(screen.getByRole('button', { name: 'Hapus' }))

    await waitFor(() => {
      expect(onDeleted).toHaveBeenCalledWith(CABANG)
    })
    expect(onClose).toHaveBeenCalled()
  })

  it('menampilkan error di dalam dialog tanpa menutupnya', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [DELETE_KEY]: { status: 500, body: SERVER_ERROR },
    })
    const { onClose, onDeleted } = renderDialog()

    await userEvent.click(screen.getByRole('button', { name: 'Hapus' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Terjadi kesalahan pada server.')
    expect(onClose).not.toHaveBeenCalled()
    expect(onDeleted).not.toHaveBeenCalled()
  })

  it('menutup dialog lewat tombol Batal tanpa menghapus', async () => {
    const fetchMock = mockFetch({ [DETAIL_URL]: { status: 200, body: DETAIL } })
    const { onClose } = renderDialog()

    await userEvent.click(screen.getByRole('button', { name: 'Batal' }))

    expect(onClose).toHaveBeenCalled()
    expect(fetchMock).not.toHaveBeenCalledWith(DETAIL_URL, expect.objectContaining({ method: 'DELETE' }))
  })
})
