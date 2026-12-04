import { FileSpreadsheet, TriangleAlert, Users, Wallet } from 'lucide-react'
import { useCabangList } from '../api/cabang'
import { useDashboardSummary } from '../api/dashboard'
import type { RingkasanCabang } from '../api/types'
import { CountPill } from '../components/CountPill'
import { type Column, DataTable } from '../components/DataTable'
import { ErrorState } from '../components/ErrorState'
import { PageHeading } from '../components/PageHeading'
import { StatCard } from '../components/StatCard'
import { StatusBadge } from '../components/StatusBadge'
import { TableCard } from '../components/TableCard'
import { formatAngka, formatRupiah, formatTanggal } from '../lib/format'

const RUPIAH_PREFIX = 'Rp'

const CABANG_COLUMNS: Column<RingkasanCabang>[] = [
  {
    key: 'no',
    header: 'No',
    className: 'font-mono text-sm text-ink-muted',
    render: (_, index) => index + 1,
  },
  {
    key: 'cabang',
    header: 'Cabang',
    render: (cabang) => (
      <div className="min-w-40">
        <p className="font-bold text-ink">{cabang.nama}</p>
        <p className="font-mono text-sm text-ink-muted">{cabang.filename}</p>
      </div>
    ),
  },
  {
    key: 'guide',
    header: 'Guide',
    align: 'right',
    className: 'font-mono tabular-nums text-ink',
    render: (cabang) => formatAngka(cabang.guide),
  },
  {
    key: 'total',
    header: 'Total Belanja',
    align: 'right',
    className: 'whitespace-nowrap font-mono font-bold tabular-nums text-ink',
    render: (cabang) => formatRupiah(cabang.total_belanja),
  },
  {
    key: 'status',
    header: 'Status',
    render: (cabang) =>
      cabang.catatan === 0 ? (
        <StatusBadge tone="success">Selesai</StatusBadge>
      ) : (
        <StatusBadge tone="warning">{`Ada catatan · ${formatAngka(cabang.catatan)}`}</StatusBadge>
      ),
  },
  {
    key: 'diunggah',
    header: 'Diunggah',
    className: 'whitespace-nowrap text-ink',
    render: (cabang) => <time dateTime={cabang.uploaded_at}>{formatTanggal(cabang.uploaded_at)}</time>,
  },
]

function DashboardStats() {
  const summary = useDashboardSummary()

  if (summary.error !== null) {
    return (
      <section className="rounded-panel bg-card p-6 shadow-panel">
        <ErrorState message={summary.error.message} onRetry={() => void summary.refetch()} />
      </section>
    )
  }

  const data = summary.data
  const loading = data === undefined

  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <StatCard
        label="Cabang Terunggah"
        value={loading ? '' : formatAngka(data.cabang_terunggah)}
        caption="File Excel yang sudah masuk"
        icon={FileSpreadsheet}
        tone="mint"
        loading={loading}
      />
      <StatCard
        label="Guide Unik"
        value={loading ? '' : formatAngka(data.guide_unik)}
        caption="Telp unik, semua cabang"
        icon={Users}
        tone="yellow"
        loading={loading}
      />
      <StatCard
        label="Total Belanja"
        prefix={RUPIAH_PREFIX}
        value={loading ? '' : formatAngka(data.total_belanja)}
        caption="Seluruh cabang"
        icon={Wallet}
        tone="green"
        loading={loading}
      />
      <StatCard
        label="Perlu Dicek"
        value={loading ? '' : formatAngka(data.perlu_dicek)}
        caption="Baris dilewati / dikoreksi"
        icon={TriangleAlert}
        tone="teal"
        loading={loading}
      />
    </div>
  )
}

function CabangTable() {
  const cabang = useCabangList()
  const items = cabang.data?.items

  return (
    <TableCard
      title="Cabang Terunggah"
      badge={items !== undefined && <CountPill>{`${formatAngka(items.length)} cabang`}</CountPill>}
    >
      <DataTable
        caption="Daftar cabang terunggah"
        columns={CABANG_COLUMNS}
        rows={items}
        rowKey={(row) => row.id}
        isPending={cabang.isPending}
        error={cabang.error}
        onRetry={() => void cabang.refetch()}
        empty={<p className="py-10 text-center text-ink-muted">Belum ada cabang. Klik Unggah untuk memulai.</p>}
      />
    </TableCard>
  )
}

export function DashboardPage() {
  return (
    <>
      <PageHeading
        title="Rekap Ranking Belanja"
        subtitle="Unggah file Excel per cabang, lihat ranking, lalu gabungkan semuanya."
      />
      <DashboardStats />
      <CabangTable />
    </>
  )
}
