import { namaFromFilename, validateUploadFile } from './uploadFile'

function fileOf(name: string, size: number): File {
  const file = new File([''], name)
  Object.defineProperty(file, 'size', { value: size })

  return file
}

describe('validateUploadFile', () => {
  it('menerima xlsx sampai 10 MB', () => {
    expect(validateUploadFile(fileOf('contoh.XLSX', 10 * 1048576))).toBeNull()
  })

  it('menolak ekstensi selain xlsx', () => {
    expect(validateUploadFile(fileOf('contoh.xls', 100))).toBe('File harus berformat .xlsx.')
  })

  it('menolak file di atas 10 MB', () => {
    expect(validateUploadFile(fileOf('contoh.xlsx', 10 * 1048576 + 1))).toBe('Ukuran file maksimal 10 MB.')
  })
})

describe('namaFromFilename', () => {
  it('membuang ekstensi terakhir dan spasi tepi', () => {
    expect(namaFromFilename(' Cabang Contoh.v2.xlsx')).toBe('Cabang Contoh.v2')
  })

  it('mempertahankan nama yang diawali titik', () => {
    expect(namaFromFilename('.xlsx')).toBe('.xlsx')
  })
})
