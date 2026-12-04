const API_BASE = '/api/v1'
const FALLBACK_CODE = 'KESALAHAN_SERVER'
const FALLBACK_DETAIL = 'Terjadi kesalahan pada server.'
const NETWORK_CODE = 'JARINGAN_GAGAL'
const NETWORK_DETAIL = 'Server tidak dapat dihubungi.'

export class ApiError extends Error {
  readonly status: number
  readonly code: string

  constructor(status: number, code: string, detail: string) {
    super(detail)
    this.name = 'ApiError'
    this.status = status
    this.code = code
  }
}

function isErrorBody(body: unknown): body is { detail: string; code: string } {
  return (
    typeof body === 'object' &&
    body !== null &&
    'detail' in body &&
    'code' in body &&
    typeof body.detail === 'string' &&
    typeof body.code === 'string'
  )
}

async function readJson(response: Response): Promise<unknown> {
  return response.json().catch(() => undefined)
}

async function toApiError(response: Response): Promise<ApiError> {
  const body = await readJson(response)
  if (isErrorBody(body)) {
    return new ApiError(response.status, body.code, body.detail)
  }
  if (body === undefined) {
    return new ApiError(response.status, NETWORK_CODE, NETWORK_DETAIL)
  }

  return new ApiError(response.status, FALLBACK_CODE, FALLBACK_DETAIL)
}

export function isClientError(error: unknown): boolean {
  return error instanceof ApiError && error.status >= 400 && error.status < 500
}

async function request<T>(path: string, init: Omit<RequestInit, 'headers'>): Promise<T> {
  let response: Response
  try {
    response = await fetch(`${API_BASE}${path}`, {
      ...init,
      headers: { Accept: 'application/json' },
    })
  } catch (error) {
    if (init.signal?.aborted === true) {
      throw error
    }
    throw new ApiError(0, NETWORK_CODE, NETWORK_DETAIL)
  }

  if (!response.ok) {
    throw await toApiError(response)
  }

  const body = await readJson(response)
  if (body === undefined) {
    throw new ApiError(response.status, FALLBACK_CODE, FALLBACK_DETAIL)
  }

  return body as T
}

export function getJson<T>(path: string, signal?: AbortSignal): Promise<T> {
  return request<T>(path, { signal })
}

export function postForm<T>(path: string, form: FormData): Promise<T> {
  return request<T>(path, { method: 'POST', body: form })
}
