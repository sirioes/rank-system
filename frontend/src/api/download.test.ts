import { stubDownloads, xlsxResponse } from '../test/downloadStubs'
import { ApiError } from './client'
import { downloadXlsx, filenameFrom } from './download'

afterEach(() => {
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

describe('filenameFrom', () => {
  it('memakai filename* bila ada', () => {
    expect(filenameFrom(`attachment; filename="a.xlsx"; filename*=UTF-8''rekap_contoh_20261103_083100.xlsx`)).toBe(
      'rekap_contoh_20261103_083100.xlsx',
    )
  })

  it('memakai filename biasa bila filename* tidak ada', () => {
    expect(filenameFrom('attachment; filename="rekap_gabungan.xlsx"')).toBe('rekap_gabungan.xlsx')
  })

  it('memakai nama cadangan bila header kosong atau rusak', () => {
    expect(filenameFrom(null)).toBe('rekap.xlsx')
    expect(filenameFrom("attachment; filename*=UTF-8''%E0%A4%A")).toBe('rekap.xlsx')
  })
})

describe('downloadXlsx', () => {
  it('menyimpan file dengan nama dari server', async () => {
    const saved = stubDownloads()
    const fetchMock = vi.fn<typeof fetch>(() => Promise.resolve(xlsxResponse('rekap_gabungan_20261103_083100.xlsx')))
    vi.stubGlobal('fetch', fetchMock)

    await downloadXlsx('/gabungan/export.xlsx')

    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/gabungan/export.xlsx')
    expect(saved).toEqual([{ href: 'blob:rekap', filename: 'rekap_gabungan_20261103_083100.xlsx' }])
  })

  it('menolak respons sukses yang bukan file Excel', async () => {
    const saved = stubDownloads()
    vi.stubGlobal(
      'fetch',
      vi.fn(() => Promise.resolve(new Response('<!doctype html>', { status: 200, headers: { 'Content-Type': 'text/html' } }))),
    )

    const error: unknown = await downloadXlsx('/gabungan/export.xlsx').catch((caught: unknown) => caught)

    expect(error).toMatchObject({ code: 'KESALAHAN_SERVER' })
    expect(saved).toHaveLength(0)
  })

  it('melaporkan koneksi putus saat file diterima sebagai gangguan jaringan', async () => {
    const saved = stubDownloads()
    const response = xlsxResponse('rekap.xlsx')
    vi.spyOn(response, 'blob').mockRejectedValue(new TypeError('network error'))
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(response)))

    const error: unknown = await downloadXlsx('/gabungan/export.xlsx').catch((caught: unknown) => caught)

    expect(error).toMatchObject({ code: 'JARINGAN_GAGAL', message: 'Server tidak dapat dihubungi.' })
    expect(saved).toHaveLength(0)
  })

  it('meneruskan error JSON dari server', async () => {
    const saved = stubDownloads()
    vi.stubGlobal(
      'fetch',
      vi.fn(() =>
        Promise.resolve(
          Response.json({ detail: 'Belum ada cabang untuk digabung.', code: 'BELUM_ADA_CABANG' }, { status: 409 }),
        ),
      ),
    )

    const error: unknown = await downloadXlsx('/gabungan/export.xlsx').catch((caught: unknown) => caught)

    expect(error).toBeInstanceOf(ApiError)
    expect(error).toMatchObject({ code: 'BELUM_ADA_CABANG', message: 'Belum ada cabang untuk digabung.' })
    expect(saved).toHaveLength(0)
  })
})
