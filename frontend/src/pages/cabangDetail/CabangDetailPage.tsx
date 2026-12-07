import * as Tabs from '@radix-ui/react-tabs'
import { Trash2, TrendingUp, TriangleAlert, Users, Wallet } from 'lucide-react'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { CABANG_TIDAK_DITEMUKAN, useCabangDetail } from '../../api/cabang'
import { ApiError } from '../../api/client'
import type { DetailCabang } from '../../api/types'
import { ErrorState } from '../../components/ErrorState'
import { type CabangTarget, HapusCabangDialog } from '../../components/HapusCabangDialog'
import { PageHeading } from '../../components/PageHeading'
import { pillClass } from '../../components/pillStyles'
import { PillButton } from '../../components/PillButton'
import { Skeleton } from '../../components/Skeleton'
import { StatCard } from '../../components/StatCard'
import { statValueSizeClass } from '../../components/statValueSize'
import { useToast } from '../../components/toast/toastContext'
import { UnduhButton } from '../../components/UnduhButton'
import { formatAngka, formatTanggal } from '../../lib/format'
import { CatatanTab } from './CatatanTab'
import { RankingTab } from './RankingTab'
import { SearchBox } from './SearchBox'
import { useDetailSearchParams } from './useDetailSearchParams'

const ID_PATTERN = /^[0-9]{1,18}$/
const RUPIAH_PREFIX = 'Rp'

const TAB_TRIGGER_CLASS =
  'flex-auto rounded-full px-3 py-3 font-mono text-xs font-bold uppercase tracking-[0.1em] text-ink-muted transition hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal data-[state=active]:bg-pill-dark data-[state=active]:text-on-accent sm:flex-none sm:px-5 sm:tracking-[0.16em]'

function Breadcrumb({ nama }: { nama: string | undefined }) {
  return (
    <nav aria-label="Breadcrumb" className="pt-2 sm:pt-4">
      <ol className="flex flex-wrap items-center gap-2 font-mono text-xs uppercase tracking-[0.16em]">
        <li>
          <Link
            to="/"
            className="rounded-sm text-teal-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal"
          >
            Dashboard
          </Link>
        </li>
        <li aria-hidden="true" className="text-ink-muted">
          /
        </li>
        <li aria-current="page" className="min-w-0 text-ink [overflow-wrap:anywhere]">
          {nama ?? '…'}
        </li>
      </ol>
    </nav>
  )
}

function NotFound() {
  return (
    <section className="flex flex-col items-center gap-4 rounded-panel bg-card p-6 text-center shadow-panel sm:p-10">
      <h1 className="text-xl font-bold text-ink">Cabang tidak ditemukan.</h1>
      <Link to="/" className={pillClass('outline')}>
        Kembali ke Dashboard
      </Link>
    </section>
  )
}

function guideTeratasCaption(detail: DetailCabang): string {
  const guide = detail.guide_teratas
  if (guide === null) {
    return 'Belum ada guide'
  }

  return `${guide.nama === '' ? guide.telp : guide.nama} · no 1`
}

function DetailStats({ detail }: { detail: DetailCabang | undefined }) {
  const loading = detail === undefined
  const guide = loading ? '' : formatAngka(detail.guide)
  const totalBelanja = loading ? '' : formatAngka(detail.total_belanja)
  const belanjaTertinggi = loading ? '' : formatAngka(detail.belanja_tertinggi)
  const invalidData = loading ? '' : formatAngka(detail.catatan)
  const valueSizeClass = statValueSizeClass([guide, totalBelanja, belanjaTertinggi, invalidData])

  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <StatCard
        label="Guide"
        value={guide}
        valueSizeClass={valueSizeClass}
        caption="Telp di cabang ini"
        icon={Users}
        tone="mint"
        loading={loading}
      />
      <StatCard
        label="Total Belanja"
        prefix={RUPIAH_PREFIX}
        value={totalBelanja}
        valueSizeClass={valueSizeClass}
        caption="Seluruh guide cabang ini"
        icon={Wallet}
        tone="green"
        loading={loading}
      />
      <StatCard
        label="Belanja Tertinggi"
        prefix={RUPIAH_PREFIX}
        value={belanjaTertinggi}
        valueSizeClass={valueSizeClass}
        caption={loading ? '' : guideTeratasCaption(detail)}
        icon={TrendingUp}
        tone="yellow"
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

function DetailHeading({ detail, onHapus }: { detail: DetailCabang | undefined; onHapus: () => void }) {
  if (detail === undefined) {
    return (
      <div className="flex flex-col gap-3 pt-2" aria-busy="true">
        <Skeleton className="h-9 w-64" />
        <Skeleton className="h-5 w-80" />
      </div>
    )
  }

  return (
    <PageHeading
      title={detail.nama}
      actions={
        <>
          <UnduhButton id={String(detail.id)} nama={detail.nama} withIcon />
          <PillButton variant="danger" onClick={onHapus}>
            <Trash2 aria-hidden="true" size={16} />
            Hapus
          </PillButton>
        </>
      }
      subtitle={
        <>
          <span className="font-mono">{detail.filename}</span>
          {` · diunggah ${formatTanggal(detail.uploaded_at)}`}
        </>
      }
    />
  )
}

function CabangDetail({ id }: { id: string }) {
  const detail = useCabangDetail(id)
  const { tab, q, page, setTab, setQ, setPage } = useDetailSearchParams()
  const [hapusOpen, setHapusOpen] = useState(false)
  const navigate = useNavigate()
  const showToast = useToast()

  if (detail.error instanceof ApiError && detail.error.code === CABANG_TIDAK_DITEMUKAN) {
    return <NotFound />
  }

  const data = detail.data

  return (
    <>
      <Breadcrumb nama={data?.nama} />
      {detail.error !== null ? (
        <section className="rounded-panel bg-card p-6 shadow-panel">
          <ErrorState message={detail.error.message} onRetry={() => void detail.refetch()} />
        </section>
      ) : (
        <>
          <DetailHeading
            detail={data}
            onHapus={() => {
              setHapusOpen(true)
            }}
          />
          <DetailStats detail={data} />
        </>
      )}
      <section className="rounded-panel bg-card p-5 shadow-panel sm:p-8">
        <Tabs.Root
          value={tab}
          onValueChange={(value) => {
            setTab(value === 'catatan' ? 'catatan' : 'ranking')
          }}
        >
          <div className="mb-4 flex flex-wrap items-end justify-between gap-4 sm:mb-6">
            <Tabs.List aria-label="Data cabang" className="flex w-full gap-1 rounded-full bg-line p-1 sm:inline-flex sm:w-auto">
              <Tabs.Trigger value="ranking" className={TAB_TRIGGER_CLASS}>
                Ranking
              </Tabs.Trigger>
              <Tabs.Trigger value="catatan" className={TAB_TRIGGER_CLASS}>
                {data === undefined ? 'Invalid Data' : `Invalid Data · ${formatAngka(data.catatan)}`}
              </Tabs.Trigger>
            </Tabs.List>
            {tab === 'ranking' && <SearchBox q={q} onSearch={setQ} />}
          </div>
          <Tabs.Content value="ranking" className="focus-visible:outline-none">
            <RankingTab id={id} q={q} page={page} onPageChange={setPage} />
          </Tabs.Content>
          <Tabs.Content value="catatan" className="focus-visible:outline-none">
            <CatatanTab id={id} page={page} onPageChange={setPage} />
          </Tabs.Content>
        </Tabs.Root>
      </section>
      <HapusCabangDialog
        cabang={hapusOpen && data !== undefined ? data : null}
        onClose={() => {
          setHapusOpen(false)
        }}
        onDeleted={(cabang: CabangTarget) => {
          void navigate('/', { replace: true })
          showToast(`Cabang '${cabang.nama}' berhasil dihapus.`)
        }}
      />
    </>
  )
}

export function CabangDetailPage() {
  const { id = '' } = useParams()

  if (!ID_PATTERN.test(id)) {
    return <NotFound />
  }

  return <CabangDetail key={id} id={id} />
}
