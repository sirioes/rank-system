export const MAX_UPLOAD_MB = 10
const BYTES_PER_MEGABYTE = 1048576
const MAX_UPLOAD_BYTES = MAX_UPLOAD_MB * BYTES_PER_MEGABYTE
export const XLSX_EXTENSION = '.xlsx'

export function validateUploadFile(file: File): string | null {
  if (!file.name.toLowerCase().endsWith(XLSX_EXTENSION)) {
    return 'File harus berformat .xlsx.'
  }
  if (file.size > MAX_UPLOAD_BYTES) {
    return `Ukuran file maksimal ${String(MAX_UPLOAD_MB)} MB.`
  }

  return null
}

export function namaFromFilename(filename: string): string {
  const extensionStart = filename.lastIndexOf('.')
  const base = extensionStart > 0 ? filename.slice(0, extensionStart) : filename

  return base.trim()
}
