import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { stubDownloads, xlsxResponse } from '../test/downloadStubs'
import { renderWithProviders } from '../test/renderWithProviders'
import { GabungButton } from './GabungButton'

afterEach(() => {
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

describe('GabungButton', () => {
  it('nonaktif dengan penjelasan bila cabang kurang dari 2', () => {
    renderWithProviders(<GabungButton cabangCount={1} />)

    const button = screen.getByRole('button', { name: 'Gabung' })
    expect(button).toBeDisabled()
    expect(button).toHaveAccessibleDescription('Unggah minimal 2 cabang untuk digabung')
  })

  it('nonaktif tanpa penjelasan selama jumlah cabang belum diketahui', () => {
    renderWithProviders(<GabungButton cabangCount={undefined} />)

    const button = screen.getByRole('button', { name: 'Gabung' })
    expect(button).toBeDisabled()
    expect(button).not.toHaveAccessibleDescription()
  })

  it('mengunduh file gabungan bila ada 2 cabang atau lebih', async () => {
    const saved = stubDownloads()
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
    renderWithProviders(<GabungButton cabangCount={2} />)

    await userEvent.click(screen.getByRole('button', { name: 'Gabung' }))
    expect(screen.getByRole('button', { name: 'Menggabung…' })).toBeDisabled()

    resolve(xlsxResponse('rekap_gabungan_20261103_083100.xlsx'))

    await waitFor(() => {
      expect(saved).toEqual([{ href: 'blob:rekap', filename: 'rekap_gabungan_20261103_083100.xlsx' }])
    })
    expect(await screen.findByRole('button', { name: 'Gabung' })).toBeEnabled()
  })

  it('menampilkan toast bila gabung gagal', async () => {
    stubDownloads()
    vi.stubGlobal(
      'fetch',
      vi.fn(() =>
        Promise.resolve(
          Response.json({ detail: 'Belum ada cabang untuk digabung.', code: 'BELUM_ADA_CABANG' }, { status: 409 }),
        ),
      ),
    )
    renderWithProviders(<GabungButton cabangCount={2} />)

    await userEvent.click(screen.getByRole('button', { name: 'Gabung' }))

    expect(await screen.findByText('Belum ada cabang untuk digabung.')).toBeInTheDocument()
  })
})
