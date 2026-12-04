import { ApiError, getJson, isClientError } from './client'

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

describe('isClientError', () => {
  it('hanya bernilai true untuk status 4xx', () => {
    expect(isClientError(new ApiError(403, 'ASAL_TIDAK_DIIZINKAN', 'x'))).toBe(true)
    expect(isClientError(new ApiError(500, 'KESALAHAN_SERVER', 'x'))).toBe(false)
    expect(isClientError(new Error('x'))).toBe(false)
  })
})
