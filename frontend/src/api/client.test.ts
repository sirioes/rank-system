import { ApiError, deleteRequest, errorMessage, getJson, isClientError, postForm, postJson } from './client'

function stubResponse(response: Response) {
  vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(response)))
}

async function captureError(promise: Promise<unknown>): Promise<ApiError> {
  const error: unknown = await promise.catch((caught: unknown) => caught)
  if (!(error instanceof ApiError)) {
    throw new Error('ApiError diharapkan')
  }

  return error
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('getJson', () => {
  it('memakai detail dan code dari server', async () => {
    stubResponse(Response.json({ detail: 'Cabang tidak ditemukan.', code: 'CABANG_TIDAK_DITEMUKAN' }, { status: 404 }))

    const error = await captureError(getJson('/cabang/9'))

    expect(error.status).toBe(404)
    expect(error.code).toBe('CABANG_TIDAK_DITEMUKAN')
    expect(error.message).toBe('Cabang tidak ditemukan.')
  })

  it('menganggap error tanpa body JSON sebagai server tidak terjangkau', async () => {
    stubResponse(new Response('', { status: 502 }))

    const error = await captureError(getJson('/dashboard/summary'))

    expect(error.code).toBe('JARINGAN_GAGAL')
    expect(error.message).toBe('Server tidak dapat dihubungi.')
  })

  it('menganggap error HTML dari server sebagai kesalahan server', async () => {
    stubResponse(new Response('<html>Fatal error</html>', { status: 500 }))

    const error = await captureError(getJson('/dashboard/summary'))

    expect(error.code).toBe('KESALAHAN_SERVER')
  })

  it('menolak respons sukses yang bukan JSON', async () => {
    stubResponse(new Response('<!doctype html>', { status: 200 }))

    const error = await captureError(getJson('/dashboard/summary'))

    expect(error.code).toBe('KESALAHAN_SERVER')
  })

  it('melaporkan kegagalan jaringan', async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.reject(new TypeError('Failed to fetch'))))

    const error = await captureError(getJson('/cabang'))

    expect(error.code).toBe('JARINGAN_GAGAL')
  })
})

describe('errorMessage', () => {
  it('memakai pesan ApiError dan pesan cadangan untuk error lain', () => {
    expect(errorMessage(new ApiError(404, 'CABANG_TIDAK_DITEMUKAN', 'Cabang tidak ditemukan.'))).toBe(
      'Cabang tidak ditemukan.',
    )
    expect(errorMessage(new TypeError('Failed to fetch'))).toBe('Terjadi kesalahan pada server.')
  })
})

describe('isClientError', () => {
  it('hanya bernilai true untuk status 4xx', () => {
    expect(isClientError(new ApiError(403, 'ASAL_TIDAK_DIIZINKAN', 'x'))).toBe(true)
    expect(isClientError(new ApiError(500, 'KESALAHAN_SERVER', 'x'))).toBe(false)
    expect(isClientError(new Error('x'))).toBe(false)
  })
})

describe('postForm', () => {
  it('mengirim FormData lewat POST', async () => {
    const fetchMock = vi.fn<typeof fetch>(() => Promise.resolve(Response.json({ id: 1 }, { status: 201 })))
    vi.stubGlobal('fetch', fetchMock)
    const form = new FormData()
    form.append('nama', 'Cabang Contoh')

    const body = await postForm<{ id: number }>('/cabang', form)

    expect(body).toEqual({ id: 1 })
    const [input, init] = fetchMock.mock.calls[0] ?? []
    expect(input).toBe('/api/v1/cabang')
    expect(init?.method).toBe('POST')
    expect(init?.body).toBe(form)
  })
})

describe('postJson', () => {
  it('mengirim body JSON lewat POST', async () => {
    const fetchMock = vi.fn<typeof fetch>(() => Promise.resolve(Response.json({ cabang_dihapus: 2 })))
    vi.stubGlobal('fetch', fetchMock)

    const body = await postJson<{ cabang_dihapus: number }>('/admin/bersihkan-data', { konfirmasi: 'HAPUS SEMUA' })

    expect(body).toEqual({ cabang_dihapus: 2 })
    const [input, init] = fetchMock.mock.calls[0] ?? []
    expect(input).toBe('/api/v1/admin/bersihkan-data')
    expect(init?.method).toBe('POST')
    expect(init?.body).toBe('{"konfirmasi":"HAPUS SEMUA"}')
    expect(init?.headers).toEqual({ Accept: 'application/json', 'Content-Type': 'application/json' })
  })
})

describe('deleteRequest', () => {
  it('menerima respons 204 tanpa body', async () => {
    const fetchMock = vi.fn<typeof fetch>(() => Promise.resolve(new Response(null, { status: 204 })))
    vi.stubGlobal('fetch', fetchMock)

    await expect(deleteRequest('/cabang/3')).resolves.toBeUndefined()

    const [input, init] = fetchMock.mock.calls[0] ?? []
    expect(input).toBe('/api/v1/cabang/3')
    expect(init?.method).toBe('DELETE')
  })

  it('melempar ApiError dari server', async () => {
    stubResponse(Response.json({ detail: 'Cabang tidak ditemukan.', code: 'CABANG_TIDAK_DITEMUKAN' }, { status: 404 }))

    const error = await captureError(deleteRequest('/cabang/9'))

    expect(error.code).toBe('CABANG_TIDAK_DITEMUKAN')
  })
})
