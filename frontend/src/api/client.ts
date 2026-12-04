const API_BASE = '/api/v1'
const JSON_MIME = 'application/json'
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

function parseJson(text: string): unknown {
  try {
    return JSON.parse(text)
  } catch {
    return undefined
  }
}

async function toApiError(response: Response): Promise<ApiError> {
  const text = await response.text().catch(() => '')
  if (text.trim() === '') {
    return new ApiError(response.status, NETWORK_CODE, NETWORK_DETAIL)
  }

  const body = parseJson(text)
  if (isErrorBody(body)) {
    return new ApiError(response.status, body.code, body.detail)
  }

  return new ApiError(response.status, FALLBACK_CODE, FALLBACK_DETAIL)
}

export function errorMessage(error: unknown): string {
  return error instanceof ApiError ? error.message : FALLBACK_DETAIL
}

export function isClientError(error: unknown): boolean {
  return error instanceof ApiError && error.status >= 400 && error.status < 500
}

type SendInit = Omit<RequestInit, 'headers'> & {
  contentType?: string
}

async function send(path: string, { contentType, ...init }: SendInit, accept: string): Promise<Response> {
  let response: Response
  try {
    response = await fetch(`${API_BASE}${path}`, {
      ...init,
      headers: contentType === undefined ? { Accept: accept } : { Accept: accept, 'Content-Type': contentType },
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

  return response
}

async function request<T>(path: string, init: SendInit): Promise<T> {
  const response = await send(path, init, JSON_MIME)
  const body = await readJson(response)
  if (body === undefined) {
    throw new ApiError(response.status, FALLBACK_CODE, FALLBACK_DETAIL)
  }

  return body as T
}

export function getJson<T>(path: string, signal?: AbortSignal): Promise<T> {
  return request<T>(path, { signal })
}

export type FileResponse = {
  blob: Blob
  contentDisposition: string | null
}

export async function getFile(path: string, accept: string): Promise<FileResponse> {
  const response = await send(path, {}, `${accept}, ${JSON_MIME}`)
  if (!(response.headers.get('Content-Type') ?? '').startsWith(accept)) {
    throw new ApiError(response.status, FALLBACK_CODE, FALLBACK_DETAIL)
  }

  let blob: Blob
  try {
    blob = await response.blob()
  } catch {
    throw new ApiError(0, NETWORK_CODE, NETWORK_DETAIL)
  }

  return { blob, contentDisposition: response.headers.get('Content-Disposition') }
}

export function postForm<T>(path: string, form: FormData): Promise<T> {
  return request<T>(path, { method: 'POST', body: form })
}

export function postJson<T>(path: string, body: unknown): Promise<T> {
  return request<T>(path, { method: 'POST', body: JSON.stringify(body), contentType: JSON_MIME })
}

export async function deleteRequest(path: string): Promise<void> {
  await send(path, { method: 'DELETE' }, JSON_MIME)
}
