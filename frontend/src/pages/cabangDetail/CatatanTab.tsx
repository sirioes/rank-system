import { useCatatan } from '../../api/cabang'
import type { CatatanBaris } from '../../api/types'
import { type Column, DataTable } from '../../components/DataTable'
import { Pagination } from '../../components/Pagination'
import { formatAngka } from '../../lib/format'

const CATATAN_COLUMNS: Column<CatatanBaris>[] = [
  {
    key: 'baris',
    header: 'Baris',
    className: 'font-mono tabular-nums text-ink-muted',
    render: (catatan) => formatAngka(catatan.baris),
  },
  {
    key: 'keterangan',
    header: 'Keterangan',
    className: 'text-ink',
    render: (catatan) => catatan.keterangan,
  },
  {
    key: 'isi',
    header: 'Isi Asli',
    className: 'font-mono text-sm text-ink [overflow-wrap:anywhere]',
    render: (catatan) => catatan.isi_asli,
  },
]

type CatatanTabProps = {
  id: string
  page: number
  onPageChange: (page: number) => void
}

export function CatatanTab({ id, page, onPageChange }: CatatanTabProps) {
  const catatan = useCatatan(id, page)
  const data = catatan.data

  return (
    <>
      <DataTable
        caption="Invalid data: baris yang dilewati atau dikoreksi"
        columns={CATATAN_COLUMNS}
        rows={data?.items}
        rowKey={(_, index) => index}
        isPending={catatan.isPending}
        isStale={catatan.isPlaceholderData}
        error={catatan.error}
        onRetry={() => void catatan.refetch()}
        empty={
          <p className="py-10 text-center text-ink-muted">
            {page > 1 ? 'Tidak ada data di halaman ini.' : 'Tidak ada invalid data.'}
          </p>
        }
      />
      {data !== undefined && (
        <Pagination page={page} pageSize={data.page_size} totalItems={data.total_items} onPageChange={onPageChange} />
      )}
    </>
  )
}
