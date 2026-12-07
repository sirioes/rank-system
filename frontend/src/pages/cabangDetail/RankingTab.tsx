import { useRanking } from '../../api/cabang'
import type { PeringkatGuide } from '../../api/types'
import { type Column, DataTable } from '../../components/DataTable'
import { Pagination } from '../../components/Pagination'
import { formatAngka, formatRupiah } from '../../lib/format'

const RANKING_COLUMNS: Column<PeringkatGuide>[] = [
  {
    key: 'no',
    header: 'No',
    className: 'font-mono text-sm tabular-nums text-ink-muted',
    render: (guide) => formatAngka(guide.no),
  },
  {
    key: 'telp',
    header: 'Telp',
    className: 'font-mono font-bold text-ink md:whitespace-nowrap',
    render: (guide) => guide.telp,
  },
  {
    key: 'nama',
    header: 'Nama',
    className: 'text-ink',
    render: (guide) => (guide.nama === '' ? <span className="text-ink-muted">-</span> : guide.nama),
  },
  {
    key: 'total',
    header: 'Total Belanja',
    align: 'right',
    className: 'font-mono font-bold tabular-nums text-ink md:whitespace-nowrap',
    render: (guide) => formatRupiah(guide.total),
  },
]

type RankingTabProps = {
  id: string
  q: string
  page: number
  onPageChange: (page: number) => void
}

function emptyMessage(q: string, page: number): string {
  if (q !== '') {
    return 'Tidak ada guide yang cocok dengan pencarian.'
  }

  return page > 1 ? 'Tidak ada data di halaman ini.' : 'Belum ada guide.'
}

export function RankingTab({ id, q, page, onPageChange }: RankingTabProps) {
  const ranking = useRanking(id, q, page)
  const data = ranking.data

  return (
    <>
      <DataTable
        caption="Ranking guide"
        columns={RANKING_COLUMNS}
        rows={data?.items}
        rowKey={(guide) => guide.telp}
        isPending={ranking.isPending}
        isStale={ranking.isPlaceholderData}
        error={ranking.error}
        onRetry={() => void ranking.refetch()}
        empty={<p className="py-10 text-center text-ink-muted">{emptyMessage(q, page)}</p>}
      />
      {data !== undefined && (
        <Pagination page={page} pageSize={data.page_size} totalItems={data.total_items} onPageChange={onPageChange} />
      )}
    </>
  )
}
