import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { stubDownloads, xlsxResponse } from '../test/downloadStubs'
import { renderWithProviders } from '../test/renderWithProviders'
import { UnduhButton } from './UnduhButton'

function UnduhButtonHost() {
  const [show, setShow] = useState(true)

  return (
    <>
      {show && <UnduhButton id="3" nama="Cabang Contoh" />}
      <button
        type="button"
        onClick={() => {
          setShow(false)
        }}
      >
        Sembunyikan
      </button>
    </>
  )
}

afterEach(() => {
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

describe('UnduhButton', () => {
  it('mengunduh rekap cabang', async () => {
    const saved = stubDownloads()
    const fetchMock = vi.fn<typeof fetch>(() => Promise.resolve(xlsxResponse('rekap_cabang-contoh_20261103_083100.xlsx')))
    vi.stubGlobal('fetch', fetchMock)
    renderWithProviders(<UnduhButton id="3" nama="Cabang Contoh" />)

    await userEvent.click(screen.getByRole('button', { name: 'Unduh rekap Cabang Contoh' }))

    await waitFor(() => {
      expect(saved).toEqual([{ href: 'blob:rekap', filename: 'rekap_cabang-contoh_20261103_083100.xlsx' }])
    })
    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/cabang/3/export.xlsx')
  })

  it('tetap menampilkan toast bila tombol sudah hilang sebelum unduhan gagal', async () => {
    stubDownloads()
    let resolve: (response: Response) => void = () => undefined
    vi.stubGlobal(
      'fetch',
      vi.fn(
        () =>
          new Promise<Response>((done) => {
            resolve = done
          }),
      ),
    )
    renderWithProviders(<UnduhButtonHost />)

    await userEvent.click(screen.getByRole('button', { name: 'Unduh rekap Cabang Contoh' }))
    await userEvent.click(screen.getByRole('button', { name: 'Sembunyikan' }))
    expect(screen.queryByRole('button', { name: 'Unduh rekap Cabang Contoh' })).not.toBeInTheDocument()
    resolve(Response.json({ detail: 'Cabang tidak ditemukan.', code: 'CABANG_TIDAK_DITEMUKAN' }, { status: 404 }))

    expect(await screen.findByText('Cabang tidak ditemukan.')).toBeInTheDocument()
  })

  it('menampilkan toast bila cabang sudah dihapus', async () => {
    stubDownloads()
    vi.stubGlobal(
      'fetch',
      vi.fn(() =>
        Promise.resolve(
          Response.json({ detail: 'Cabang tidak ditemukan.', code: 'CABANG_TIDAK_DITEMUKAN' }, { status: 404 }),
        ),
      ),
    )
    renderWithProviders(<UnduhButton id="3" nama="Cabang Contoh" />)

    await userEvent.click(screen.getByRole('button', { name: 'Unduh rekap Cabang Contoh' }))

    expect(await screen.findByText('Cabang tidak ditemukan.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Unduh rekap Cabang Contoh' })).toBeEnabled()
  })
})
