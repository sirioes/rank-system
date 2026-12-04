import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { renderWithProviders } from '../test/renderWithProviders'
import { UploadDialog } from './UploadDialog'

const DETAIL = {
  id: 7,
  nama: 'Cabang Contoh',
  filename: 'Cabang Contoh.xlsx',
  uploaded_at: '2026-11-03T00:52:00Z',
  guide: 3,
  total_belanja: 1500000,
  catatan: 0,
  belanja_tertinggi: 750000,
  rows_ok: 3,
  rows_skipped: 0,
  peringatan: null,
}

type Reply = { status: number; body: unknown }

function stubUpload(...replies: Reply[]) {
  const queue = [...replies]
  const fetchMock = vi.fn<typeof fetch>(() => {
    const reply = queue.shift()
    if (reply === undefined) {
      return Promise.reject(new Error('Upload tidak di-mock'))
    }

    return Promise.resolve(Response.json(reply.body, { status: reply.status }))
  })
  vi.stubGlobal('fetch', fetchMock)

  return fetchMock
}

function sentForm(fetchMock: ReturnType<typeof stubUpload>, call: number): FormData {
  const body = fetchMock.mock.calls[call]?.[1]?.body
  if (!(body instanceof FormData)) {
    throw new Error('FormData diharapkan')
  }

  return body
}

function xlsx(name = 'Cabang Contoh.xlsx'): File {
  return new File(['isi'], name)
}

function renderDialog() {
  const onOpenChange = vi.fn<(open: boolean) => void>()
  const onUploaded = vi.fn()
  renderWithProviders(<UploadDialog open onOpenChange={onOpenChange} onUploaded={onUploaded} />)

  return { onOpenChange, onUploaded }
}

async function pilihFile(file: File, applyAccept = true) {
  const user = userEvent.setup({ applyAccept })
  await user.upload(screen.getByLabelText(/Seret file ke sini/), file)

  return user
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('UploadDialog', () => {
  it('mengisi nama cabang dari nama file', async () => {
    renderDialog()

    await pilihFile(xlsx('Cabang Contoh.xlsx'))

    expect(screen.getByLabelText('Nama Cabang')).toHaveValue('Cabang Contoh')
  })

  it('menolak file selain xlsx tanpa mengirim', async () => {
    const fetchMock = stubUpload()
    renderDialog()

    const user = await pilihFile(new File(['isi'], 'contoh.csv'), false)
    await user.click(screen.getByRole('button', { name: 'Unggah' }))

    expect(screen.getByRole('alert')).toHaveTextContent('File harus berformat .xlsx.')
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('mengunggah lalu menutup dialog', async () => {
    const fetchMock = stubUpload({ status: 201, body: DETAIL })
    const { onOpenChange, onUploaded } = renderDialog()

    const user = await pilihFile(xlsx())
    await user.clear(screen.getByLabelText('Nama Cabang'))
    await user.type(screen.getByLabelText('Nama Cabang'), '  Cabang Baru ')
    await user.click(screen.getByRole('button', { name: 'Unggah' }))

    await waitFor(() => {
      expect(onOpenChange).toHaveBeenCalledWith(false)
    })
    expect(onUploaded).toHaveBeenCalledWith(DETAIL)
    const form = sentForm(fetchMock, 0)
    expect(form.get('nama')).toBe('Cabang Baru')
    expect(form.get('timpa')).toBe('0')
    expect(form.get('file')).toBeInstanceOf(File)
  })

  it('meminta konfirmasi lalu menimpa bila nama sudah ada', async () => {
    const fetchMock = stubUpload(
      { status: 409, body: { detail: 'Cabang sudah ada.', code: 'CABANG_SUDAH_ADA' } },
      { status: 201, body: DETAIL },
    )
    const { onOpenChange } = renderDialog()

    const user = await pilihFile(xlsx())
    await user.click(screen.getByRole('button', { name: 'Unggah' }))

    expect(await screen.findByText("Cabang 'Cabang Contoh' sudah ada. Timpa dengan file ini?")).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Timpa' }))

    await waitFor(() => {
      expect(onOpenChange).toHaveBeenCalledWith(false)
    })
    expect(sentForm(fetchMock, 1).get('timpa')).toBe('1')
  })

  it('kembali ke formulir bila timpa dibatalkan', async () => {
    stubUpload({ status: 409, body: { detail: 'Cabang sudah ada.', code: 'CABANG_SUDAH_ADA' } })
    const { onOpenChange } = renderDialog()

    const user = await pilihFile(xlsx())
    await user.click(screen.getByRole('button', { name: 'Unggah' }))
    await user.click(await screen.findByRole('button', { name: 'Batal' }))

    expect(screen.getByLabelText('Nama Cabang')).toHaveValue('Cabang Contoh')
    expect(onOpenChange).not.toHaveBeenCalled()
  })

  it('menampilkan pesan FILE_TERLALU_BESAR dari server tanpa menutup dialog', async () => {
    stubUpload({ status: 413, body: { detail: 'Ukuran file maksimal 10 MB.', code: 'FILE_TERLALU_BESAR' } })
    const { onOpenChange } = renderDialog()

    const user = await pilihFile(xlsx())
    await user.click(screen.getByRole('button', { name: 'Unggah' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Ukuran file maksimal 10 MB.')
    expect(onOpenChange).not.toHaveBeenCalled()
  })
})

describe('UploadDialog scroll lock', () => {
  it('mengunci scroll body tanpa inline style selama terbuka', () => {
    const { unmount } = renderWithProviders(<UploadDialog open onOpenChange={vi.fn()} onUploaded={vi.fn()} />)

    expect(document.body).toHaveClass('overflow-hidden')
    expect(document.head.querySelector('style')).toBeNull()

    unmount()
    expect(document.body).not.toHaveClass('overflow-hidden')
  })
})

describe('UploadDialog ganti file', () => {
  it('mengganti nama otomatis tetapi mempertahankan nama yang diketik', async () => {
    renderDialog()
    const user = await pilihFile(xlsx('Cabang A.xlsx'))

    await user.upload(screen.getByLabelText(/klik untuk mengganti/), xlsx('Cabang B.xlsx'))
    expect(screen.getByLabelText('Nama Cabang')).toHaveValue('Cabang B')

    await user.clear(screen.getByLabelText('Nama Cabang'))
    await user.type(screen.getByLabelText('Nama Cabang'), 'Cabang Pilihan')
    await user.upload(screen.getByLabelText(/klik untuk mengganti/), xlsx('Cabang C.xlsx'))
    expect(screen.getByLabelText('Nama Cabang')).toHaveValue('Cabang Pilihan')
  })
})
