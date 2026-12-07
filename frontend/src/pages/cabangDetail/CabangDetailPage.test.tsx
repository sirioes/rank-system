import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { mockFetch, requestUrl } from '../../test/mockFetch'
import { renderWithProviders } from '../../test/renderWithProviders'
import { CabangDetailPage } from './CabangDetailPage'

const DETAIL = {
  id: 3,
  nama: 'Cabang Contoh',
  filename: 'contoh.xlsx',
  uploaded_at: '2026-11-03T00:31:00Z',
  guide: 120,
  total_belanja: 150000000,
  catatan: 4,
  belanja_tertinggi: 15250000,
  guide_teratas: { telp: '081200000001', nama: 'Contoh Satu' },
  rows_ok: 130,
  rows_skipped: 2,
  peringatan: null,
}

const PERINGKAT = [
  { no: 1, telp: '081200000001', nama: 'Contoh Satu', total: 15250000 },
  { no: 2, telp: '081200000002', nama: 'Contoh Dua', total: 12400000 },
  { no: 3, telp: '081200000003', nama: '', total: 12400000 },
  { no: 4, telp: '081200000004', nama: 'Contoh Empat', total: 0 },
]

function ranking(page: number, totalItems = 120) {
  return { status: 200, body: { items: PERINGKAT, page, page_size: 50, total_items: totalItems, total_belanja: 150000000 } }
}

const CATATAN = {
  status: 200,
  body: {
    items: [
      { baris: 6, keterangan: 'telp tidak valid, dilewati', isi_asli: "['Contoh', '0812', 1000]" },
      { baris: 7, keterangan: '250 dikali 1000 -> 250000', isi_asli: "['Contoh', '081200000004', 250]" },
    ],
    page: 1,
    page_size: 50,
    total_items: 2,
  },
}

const DETAIL_URL = '/api/v1/cabang/3'
const RANKING_URL = '/api/v1/cabang/3/ranking'

function renderDetail(url: string) {
  renderWithProviders(<CabangDetailPage />, { path: '/cabang/:id', url })
}

function location(): string {
  return screen.getByTestId('location').textContent
}

function calledUrls(fetchMock: ReturnType<typeof mockFetch>): string[] {
  return fetchMock.mock.calls.map(([input]) => requestUrl(input))
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('CabangDetailPage', () => {
  it('menampilkan ringkasan dan ranking cabang', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?page=1&page_size=50`]: ranking(1),
    })

    renderDetail('/cabang/3')

    expect(await screen.findByRole('heading', { level: 1, name: 'Cabang Contoh' })).toBeInTheDocument()
    expect(screen.getByText('contoh.xlsx')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Unduh rekap Cabang Contoh' })).toBeEnabled()
    const belanjaTertinggi = screen.getByRole('heading', { name: 'Belanja Tertinggi' }).closest('section')
    if (belanjaTertinggi === null) {
      throw new Error('Kartu Belanja Tertinggi tidak ditemukan')
    }
    expect(belanjaTertinggi).toHaveTextContent('15.250.000')
    expect(within(belanjaTertinggi).getByText('Contoh Satu')).toBeInTheDocument()
    expect(belanjaTertinggi).not.toHaveTextContent('no 1')
    expect(screen.getByRole('tab', { name: 'Invalid Data · 4' })).toBeInTheDocument()

    const rows = within(await screen.findByRole('table')).getAllByRole('row')
    expect(rows).toHaveLength(5)
    expect(rows[1]).toHaveTextContent('081200000001')
    expect(rows[1]).toHaveTextContent('Rp 15.250.000')
    expect(within(rows[0] as HTMLElement).getAllByRole('columnheader').map((cell) => cell.textContent)).toEqual([
      'No',
      'Telp',
      'Nama',
      'Total Belanja',
    ])
    expect(rows[3]).toHaveTextContent('3081200000003-')
    expect(rows[4]).toHaveTextContent('4081200000004Contoh EmpatRp 0')
    expect(screen.getByText('Menampilkan 1–50 dari 120 · Halaman 1 dari 3')).toBeInTheDocument()
  })

  it('membaca q dan page dari URL', async () => {
    const fetchMock = mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?q=0812&page=2&page_size=50`]: ranking(2),
    })

    renderDetail('/cabang/3?q=0812&page=2')

    expect(await screen.findByRole('table')).toBeInTheDocument()
    expect(screen.getByLabelText('Cari telp atau nama')).toHaveValue('0812')
    expect(calledUrls(fetchMock)).toContain(`${RANKING_URL}?q=0812&page=2&page_size=50`)
  })

  it('mencari setelah jeda dan kembali ke halaman 1', async () => {
    const fetchMock = mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?page=2&page_size=50`]: ranking(2),
      [`${RANKING_URL}?q=Contoh+Satu&page=1&page_size=50`]: ranking(1, 1),
    })
    const user = userEvent.setup()
    renderDetail('/cabang/3?page=2')
    await screen.findByRole('table')

    await user.type(screen.getByLabelText('Cari telp atau nama'), ' Contoh Satu ')

    await waitFor(() => {
      expect(location()).toBe('/cabang/3?q=Contoh+Satu')
    })
    await waitFor(() => {
      expect(calledUrls(fetchMock)).toContain(`${RANKING_URL}?q=Contoh+Satu&page=1&page_size=50`)
    })
    const searchCalls = calledUrls(fetchMock).filter((url) => url.includes('q='))
    expect(searchCalls).toHaveLength(1)
  })

  it('berpindah halaman lewat pagination', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?page=1&page_size=50`]: ranking(1),
      [`${RANKING_URL}?page=2&page_size=50`]: ranking(2),
    })
    const user = userEvent.setup()
    renderDetail('/cabang/3')

    expect(await screen.findByRole('button', { name: 'Sebelumnya' })).toBeDisabled()
    await user.click(screen.getByRole('button', { name: 'Selanjutnya' }))

    expect(location()).toBe('/cabang/3?page=2')
    expect(await screen.findByText('Menampilkan 51–100 dari 120 · Halaman 2 dari 3')).toBeInTheDocument()
  })

  it('menampilkan invalid data di tab Invalid Data', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?q=0812&page=2&page_size=50`]: ranking(2),
      ['/api/v1/cabang/3/catatan?page=1&page_size=50']: CATATAN,
    })
    const user = userEvent.setup()
    renderDetail('/cabang/3?q=0812&page=2')

    await user.click(await screen.findByRole('tab', { name: 'Invalid Data · 4' }))

    expect(location()).toBe('/cabang/3?q=0812&tab=catatan')
    expect(await screen.findByText('250 dikali 1000 -> 250000')).toBeInTheDocument()
    expect(screen.queryByLabelText('Cari telp atau nama')).not.toBeInTheDocument()
  })

  it('menampilkan pesan bila pencarian tidak cocok', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?q=zzz&page=1&page_size=50`]: {
        status: 200,
        body: { items: [], page: 1, page_size: 50, total_items: 0, total_belanja: 150000000 },
      },
    })

    renderDetail('/cabang/3?q=zzz')

    expect(await screen.findByText('Tidak ada guide yang cocok dengan pencarian.')).toBeInTheDocument()
    expect(screen.queryByRole('navigation', { name: 'Navigasi halaman' })).not.toBeInTheDocument()
  })

  it('menampilkan cabang tidak ditemukan untuk 404', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 404, body: { detail: 'Cabang tidak ditemukan.', code: 'CABANG_TIDAK_DITEMUKAN' } },
      [`${RANKING_URL}?page=1&page_size=50`]: {
        status: 404,
        body: { detail: 'Cabang tidak ditemukan.', code: 'CABANG_TIDAK_DITEMUKAN' },
      },
    })

    renderDetail('/cabang/3')

    expect(await screen.findByRole('heading', { name: 'Cabang tidak ditemukan.' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Kembali ke Dashboard' })).toHaveAttribute('href', '/')
  })

  it('menghapus cabang lalu kembali ke dashboard', async () => {
    const fetchMock = mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?page=1&page_size=50`]: ranking(1),
      [`DELETE ${DETAIL_URL}`]: { status: 204, body: null },
    })
    renderDetail('/cabang/3?tab=catatan')
    await screen.findByRole('heading', { level: 1, name: 'Cabang Contoh' })
    fetchMock.mockClear()

    await userEvent.click(screen.getByRole('button', { name: 'Hapus' }))
    expect(
      screen.getByText('120 guide dan 130 baris data akan dihapus permanen dan tidak dapat dikembalikan.'),
    ).toBeInTheDocument()
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Hapus' }))

    await waitFor(() => {
      expect(location()).toBe('/')
    })
    expect(await screen.findByText("Cabang 'Cabang Contoh' berhasil dihapus.")).toBeInTheDocument()
    expect(fetchMock.mock.calls.map(([input, init]) => `${init?.method ?? 'GET'} ${requestUrl(input)}`)).toEqual([
      `DELETE ${DETAIL_URL}`,
    ])
  })

  it('tidak memanggil API untuk id yang tidak valid', () => {
    const fetchMock = mockFetch({})

    renderDetail('/cabang/abc')

    expect(screen.getByRole('heading', { name: 'Cabang tidak ditemukan.' })).toBeInTheDocument()
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('mengabaikan page yang tidak valid', async () => {
    const fetchMock = mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      [`${RANKING_URL}?page=1&page_size=50`]: ranking(1),
    })

    renderDetail('/cabang/3?page=-5')

    expect(await screen.findByRole('table')).toBeInTheDocument()
    expect(calledUrls(fetchMock)).toContain(`${RANKING_URL}?page=1&page_size=50`)
  })
})

describe('CabangDetailPage halaman kosong', () => {
  it('tetap menampilkan pagination agar dapat kembali dari halaman kosong', async () => {
    mockFetch({
      [DETAIL_URL]: { status: 200, body: DETAIL },
      ['/api/v1/cabang/3/catatan?page=4&page_size=50']: {
        status: 200,
        body: { items: [], page: 4, page_size: 50, total_items: 0 },
      },
      ['/api/v1/cabang/3/catatan?page=1&page_size=50']: CATATAN,
    })
    const user = userEvent.setup()
    renderDetail('/cabang/3?tab=catatan&page=4')

    expect(await screen.findByText('Tidak ada data di halaman ini.')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Sebelumnya' }))

    expect(location()).toBe('/cabang/3?tab=catatan')
    expect(await screen.findByText('telp tidak valid, dilewati')).toBeInTheDocument()
  })
})
