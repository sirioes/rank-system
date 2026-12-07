import { formatAngka } from '../lib/format'
import { PillButton } from './PillButton'

type PaginationProps = {
  page: number
  pageSize: number
  totalItems: number
  onPageChange: (page: number) => void
}

function summary(page: number, pageSize: number, totalItems: number, totalPages: number): string {
  const halaman = `Halaman ${formatAngka(page)} dari ${formatAngka(totalPages)}`
  const from = (page - 1) * pageSize + 1
  if (from > totalItems) {
    return halaman
  }
  const to = Math.min(page * pageSize, totalItems)

  return `Menampilkan ${formatAngka(from)}–${formatAngka(to)} dari ${formatAngka(totalItems)} · ${halaman}`
}

export function Pagination({ page, pageSize, totalItems, onPageChange }: PaginationProps) {
  if (totalItems === 0 && page <= 1) {
    return null
  }

  const totalPages = Math.max(1, Math.ceil(totalItems / pageSize))

  return (
    <nav aria-label="Navigasi halaman" className="mt-6 flex flex-wrap items-center justify-between gap-4">
      <p className="font-mono text-xs uppercase tracking-[0.12em] text-ink-muted">
        {summary(page, pageSize, totalItems, totalPages)}
      </p>
      <div className="flex w-full flex-wrap gap-3 sm:w-auto [&>*]:flex-1 sm:[&>*]:flex-none">
        <PillButton
          variant="outline"
          disabled={page <= 1}
          onClick={() => {
            onPageChange(Math.min(page - 1, totalPages))
          }}
        >
          Sebelumnya
        </PillButton>
        <PillButton
          variant="outline"
          disabled={page >= totalPages}
          onClick={() => {
            onPageChange(page + 1)
          }}
        >
          Selanjutnya
        </PillButton>
      </div>
    </nav>
  )
}
