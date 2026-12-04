import type { ReactNode } from 'react'
import { ErrorState } from './ErrorState'
import { Skeleton } from './Skeleton'

export type Column<Row> = {
  key: string
  header: string
  headerHidden?: boolean
  align?: 'left' | 'right'
  className?: string
  render: (row: Row, index: number) => ReactNode
}

type DataTableProps<Row> = {
  caption: string
  columns: Column<Row>[]
  rows: Row[] | undefined
  rowKey: (row: Row, index: number) => string | number
  isPending: boolean
  isStale?: boolean
  error: Error | null
  onRetry: () => void
  empty: ReactNode
}

const SKELETON_ROWS = 3

function alignClass(align: Column<unknown>['align']): string {
  return align === 'right' ? 'text-right' : 'text-left'
}

export function DataTable<Row>({
  caption,
  columns,
  rows,
  rowKey,
  isPending,
  isStale = false,
  error,
  onRetry,
  empty,
}: DataTableProps<Row>) {
  if (error !== null) {
    return <ErrorState message={error.message} onRetry={onRetry} />
  }

  if (!isPending && rows?.length === 0) {
    return <>{empty}</>
  }

  return (
    <div className="overflow-x-auto">
      <table aria-busy={isPending} className="w-full border-collapse">
        <caption className="sr-only">{caption}</caption>
        <thead>
          <tr className="border-b border-line">
            {columns.map((column) => (
              <th
                key={column.key}
                scope="col"
                className={`whitespace-nowrap px-3 pb-4 font-mono text-xs font-normal uppercase tracking-[0.12em] text-ink-muted first:pl-0 last:pr-0 ${alignClass(column.align)}`}
              >
                {column.headerHidden === true ? <span className="sr-only">{column.header}</span> : column.header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className={isStale ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
          {isPending || rows === undefined
            ? Array.from({ length: SKELETON_ROWS }, (_, index) => (
                <tr key={index} className="border-b border-line">
                  {columns.map((column) => (
                    <td key={column.key} className="px-3 py-5 first:pl-0 last:pr-0">
                      <Skeleton className="h-4 w-full" />
                    </td>
                  ))}
                </tr>
              ))
            : rows.map((row, index) => (
                <tr key={rowKey(row, index)} className="border-b border-line">
                  {columns.map((column) => (
                    <td
                      key={column.key}
                      className={`px-3 py-5 align-middle first:pl-0 last:pr-0 ${alignClass(column.align)} ${column.className ?? ''}`}
                    >
                      {column.render(row, index)}
                    </td>
                  ))}
                </tr>
              ))}
        </tbody>
      </table>
    </div>
  )
}
