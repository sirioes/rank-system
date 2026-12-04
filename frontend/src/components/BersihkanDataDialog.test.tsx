import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { mockFetch } from '../test/mockFetch'
import { renderWithProviders } from '../test/renderWithProviders'
import { BersihkanDataDialog } from './BersihkanDataDialog'

const BERSIHKAN_KEY = 'POST /api/v1/admin/bersihkan-data'

function renderDialog() {
  const onOpenChange = vi.fn<(open: boolean) => void>()
  const onCleared = vi.fn()
  renderWithProviders(<BersihkanDataDialog open onOpenChange={onOpenChange} cabangCount={3} onCleared={onCleared} />)

  return { onOpenChange, onCleared }
}

function konfirmasiInput(): HTMLElement {
  return screen.getByLabelText('Ketik HAPUS SEMUA untuk melanjutkan.')
}

function hapusSemuaButton(): HTMLElement {
  return screen.getByRole('button', { name: 'HAPUS SEMUA' })
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('BersihkanDataDialog', () => {
  it('menampilkan jumlah cabang yang akan dihapus', () => {
    renderDialog()

    expect(screen.getByRole('heading', { name: 'Bersihkan seluruh data?' })).toBeInTheDocument()
    expect(
      screen.getByText('3 cabang dan seluruh barisnya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.'),
    ).toBeInTheDocument()
  })

  it.each(['', 'hapus semua', 'HAPUS SEMUA ', ' HAPUS SEMUA', 'HAPUS'])(
    'menonaktifkan tombol bila teks konfirmasi %j',
    async (teks) => {
      renderDialog()

      if (teks !== '') {
        await userEvent.type(konfirmasiInput(), teks)
      }

      expect(hapusSemuaButton()).toBeDisabled()
    },
  )

  it('mengirim konfirmasi lalu menutup dialog', async () => {
    const fetchMock = mockFetch({ [BERSIHKAN_KEY]: { status: 200, body: { cabang_dihapus: 3, baris_dihapus: 1200 } } })
    const { onOpenChange, onCleared } = renderDialog()

    await userEvent.type(konfirmasiInput(), 'HAPUS SEMUA')
    expect(hapusSemuaButton()).toBeEnabled()
    await userEvent.click(hapusSemuaButton())

    await waitFor(() => {
      expect(onCleared).toHaveBeenCalled()
    })
    expect(onOpenChange).toHaveBeenCalledWith(false)
    expect(fetchMock.mock.calls[0]?.[1]?.body).toBe('{"konfirmasi":"HAPUS SEMUA"}')
  })

  it('mengirim lewat tombol Enter bila teks cocok', async () => {
    const fetchMock = mockFetch({ [BERSIHKAN_KEY]: { status: 200, body: { cabang_dihapus: 3, baris_dihapus: 1200 } } })
    renderDialog()

    await userEvent.type(konfirmasiInput(), 'HAPUS SEMUA{Enter}')

    await waitFor(() => {
      expect(fetchMock).toHaveBeenCalledTimes(1)
    })
  })

  it('tidak mengirim lewat Enter bila teks belum cocok', async () => {
    const fetchMock = mockFetch({})
    renderDialog()

    await userEvent.type(konfirmasiInput(), 'hapus semua{Enter}')

    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('menampilkan error di dalam dialog tanpa menutupnya', async () => {
    mockFetch({ [BERSIHKAN_KEY]: { status: 400, body: { detail: 'Teks konfirmasi tidak sesuai.', code: 'KONFIRMASI_SALAH' } } })
    const { onOpenChange, onCleared } = renderDialog()

    await userEvent.type(konfirmasiInput(), 'HAPUS SEMUA')
    await userEvent.click(hapusSemuaButton())

    expect(await screen.findByRole('alert')).toHaveTextContent('Teks konfirmasi tidak sesuai.')
    expect(onOpenChange).not.toHaveBeenCalledWith(false)
    expect(onCleared).not.toHaveBeenCalled()
  })
})
