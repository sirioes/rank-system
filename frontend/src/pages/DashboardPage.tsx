import { Eraser, FileSpreadsheet, TriangleAlert, Upload, Users, Wallet } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { useCabangList } from '../api/cabang'
import { useDashboardSummary } from '../api/dashboard'
import type { DetailCabang, RingkasanCabang } from '../api/types'
import { BersihkanDataDialog } from '../components/BersihkanDataDialog'
import { CountPill } from '../components/CountPill'
import { type Column, DataTable } from '../components/DataTable'
import { ErrorState } from '../components/ErrorState'
import { GabungButton } from '../components/GabungButton'
import { PageHeading } from '../components/PageHeading'
import { pillClass } from '../components/pillStyles'
import { PillButton } from '../components/PillButton'
import { StatCard } from '../components/StatCard'
import { statValueSizeClass } from '../components/statValueSize'
import { StatusBadge } from '../components/StatusBadge'
import { TableCard } from '../components/TableCard'
import { useToast } from '../components/toast/toastContext'
import { UploadDialog } from '../components/UploadDialog'
import { formatAngka, formatRupiah, formatTanggal } from '../lib/format'

const RUPIAH_PREFIX = 'Rp'

const CABANG_COLUMNS: Column<RingkasanCabang>[] = [
  {
    key: 'cabang',
    header: 'Cabang',
    render: (cabang) => (
      <div className="min-w-0 lg:min-w-40">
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
    className: 'font-mono font-bold tabular-nums text-ink lg:whitespace-nowrap',
    render: (cabang) => formatRupiah(cabang.total_belanja),
  },
  {
    key: 'status',
    header: 'Status',
    render: (cabang) =>
      cabang.catatan === 0 ? (
        <StatusBadge tone="success">Selesai</StatusBadge>
      ) : (
        <StatusBadge tone="warning">{`Ada invalid data · ${formatAngka(cabang.catatan)}`}</StatusBadge>
      ),
  },
  {
    key: 'diunggah',
    header: 'Diunggah',
    className: 'text-ink lg:whitespace-nowrap',
    render: (cabang) => <time dateTime={cabang.uploaded_at}>{formatTanggal(cabang.uploaded_at)}</time>,
  },
  {
    key: 'aksi',
    header: 'Aksi',
    headerHidden: true,
    align: 'right',
    className: 'max-lg:before:hidden',
    render: (cabang) => (
      <Link
        to={`/cabang/${String(cabang.id)}`}
        aria-label={`Detail ${cabang.nama}`}
        className={`${pillClass('outline')} max-lg:mt-2 max-lg:w-full`}
      >
        Detail
      </Link>
    ),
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
  const cabangTerunggah = loading ? '' : formatAngka(data.cabang_terunggah)
  const guide = loading ? '' : formatAngka(data.guide_unik)
  const totalBelanja = loading ? '' : formatAngka(data.total_belanja)
  const invalidData = loading ? '' : formatAngka(data.perlu_dicek)
  const valueSizeClass = statValueSizeClass([cabangTerunggah, guide, totalBelanja, invalidData])

  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <StatCard
        label="Cabang Terunggah"
        value={cabangTerunggah}
        valueSizeClass={valueSizeClass}
        caption="File Excel yang sudah masuk"
        icon={FileSpreadsheet}
        tone="mint"
        loading={loading}
      />
      <StatCard
        label="Guide"
        value={guide}
        valueSizeClass={valueSizeClass}
        caption="Telp, semua cabang"
        icon={Users}
        tone="yellow"
        loading={loading}
      />
      <StatCard
        label="Total Belanja"
        prefix={RUPIAH_PREFIX}
        value={totalBelanja}
        valueSizeClass={valueSizeClass}
        caption="Seluruh cabang"
        icon={Wallet}
        tone="green"
        loading={loading}
      />
      <StatCard
        label="Invalid Data"
        value={invalidData}
        valueSizeClass={valueSizeClass}
        caption="Baris dilewati / dikoreksi"
        icon={TriangleAlert}
        tone="teal"
        loading={loading}
      />
    </div>
  )
}

function UnggahButton({ onClick }: { onClick: () => void }) {
  return (
    <PillButton onClick={onClick}>
      <Upload aria-hidden="true" size={16} />
      Unggah
    </PillButton>
  )
}

function CabangTable({ onUnggah }: { onUnggah: () => void }) {
  const cabang = useCabangList()
  const items = cabang.data?.items

  return (
    <TableCard
      title="Cabang Terunggah"
      badge={items !== undefined && <CountPill>{`${formatAngka(items.length)} cabang`}</CountPill>}
    >
      <DataTable
        caption="Daftar cabang terunggah"
        stackBelow="lg"
        columns={CABANG_COLUMNS}
        rows={items}
        rowKey={(row) => row.id}
        isPending={cabang.isPending}
        error={cabang.error}
        onRetry={() => void cabang.refetch()}
        empty={
          <div className="flex flex-col items-center gap-4 py-10 text-center">
            <p className="text-ink-muted">Belum ada cabang. Klik Unggah untuk memulai.</p>
            <UnggahButton onClick={onUnggah} />
          </div>
        }
      />
    </TableCard>
  )
}

function BersihkanDataButton({ cabangCount, onClick }: { cabangCount: number | undefined; onClick: () => void }) {
  return (
    <PillButton variant="danger" disabled={cabangCount === undefined || cabangCount === 0} onClick={onClick}>
      <Eraser aria-hidden="true" size={16} />
      Bersihkan Data
    </PillButton>
  )
}

export function DashboardPage() {
  const [uploadOpen, setUploadOpen] = useState(false)
  const [bersihkanOpen, setBersihkanOpen] = useState(false)
  const showToast = useToast()
  const cabangCount = useCabangList().data?.items.length

  const openUpload = () => {
    setUploadOpen(true)
  }

  const handleUploaded = (cabang: DetailCabang) => {
    showToast(`Cabang '${cabang.nama}' berhasil diunggah.`)
    if (cabang.peringatan !== null) {
      showToast(cabang.peringatan, 'warning')
    }
  }

  const handleCleared = () => {
    showToast('Data berhasil dibersihkan.')
  }

  return (
    <>
      <PageHeading
        title="Ranking Guide"
        subtitle="Unggah file Excel per cabang, lihat ranking, lalu gabungkan semuanya."
        actions={
          <>
            <UnggahButton onClick={openUpload} />
            <GabungButton cabangCount={cabangCount} />
            <BersihkanDataButton
              cabangCount={cabangCount}
              onClick={() => {
                setBersihkanOpen(true)
              }}
            />
          </>
        }
      />
      <DashboardStats />
      <CabangTable onUnggah={openUpload} />
      <UploadDialog open={uploadOpen} onOpenChange={setUploadOpen} onUploaded={handleUploaded} />
      <BersihkanDataDialog
        open={bersihkanOpen}
        onOpenChange={setBersihkanOpen}
        cabangCount={cabangCount ?? 0}
        onCleared={handleCleared}
      />
    </>
  )
}
