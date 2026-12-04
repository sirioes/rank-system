import { getFile } from './client'

const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
const FALLBACK_FILENAME = 'rekap.xlsx'
const ENCODED_FILENAME = /filename\*=UTF-8''([^;]+)/i
const QUOTED_FILENAME = /filename="([^"]+)"/i
const REVOKE_DELAY_MS = 60_000

function decode(value: string): string | null {
  try {
    return decodeURIComponent(value.trim())
  } catch {
    return null
  }
}

export function filenameFrom(contentDisposition: string | null): string {
  if (contentDisposition === null) {
    return FALLBACK_FILENAME
  }

  const encoded = ENCODED_FILENAME.exec(contentDisposition)?.[1]
  const decoded = encoded === undefined ? null : decode(encoded)
  if (decoded !== null && decoded !== '') {
    return decoded
  }

  const quoted = QUOTED_FILENAME.exec(contentDisposition)?.[1]

  return quoted === undefined || quoted === '' ? FALLBACK_FILENAME : quoted
}

function saveBlob(blob: Blob, filename: string): void {
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  document.body.append(link)
  link.click()
  link.remove()
  window.setTimeout(() => {
    URL.revokeObjectURL(url)
  }, REVOKE_DELAY_MS)
}

export async function downloadXlsx(path: string): Promise<void> {
  const { blob, contentDisposition } = await getFile(path, XLSX_MIME)
  saveBlob(blob, filenameFrom(contentDisposition))
}
