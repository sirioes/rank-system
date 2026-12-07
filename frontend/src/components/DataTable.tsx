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

export type StackBreakpoint = 'md' | 'lg'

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
  stackBelow?: StackBreakpoint
}

type StackClasses = {
  wrapper: string
  table: string
  thead: string
  tbody: string
  row: string
  cell: string
}

const SKELETON_ROWS = 3

const STACK_CLASSES: Record<StackBreakpoint, StackClasses> = {
  md: {
    wrapper: 'md:overflow-x-auto',
    table: 'max-md:block',
    thead: 'max-md:sr-only',
    tbody: 'max-md:block',
    row: 'max-md:block max-md:py-3',
    cell: 'max-md:flex max-md:min-w-0 max-md:items-center max-md:justify-between max-md:gap-4 max-md:px-0 max-md:py-1.5 max-md:text-right max-md:[overflow-wrap:anywhere] max-md:before:whitespace-normal max-md:before:text-left max-md:before:font-mono max-md:before:font-normal max-md:before:[overflow-wrap:normal] max-md:before:text-xs max-md:before:uppercase max-md:before:tracking-[0.12em] max-md:before:text-ink-muted max-md:before:content-[attr(data-label)]',
  },
  lg: {
    wrapper: 'lg:overflow-x-auto',
    table: 'max-lg:block',
    thead: 'max-lg:sr-only',
    tbody: 'max-lg:block',
    row: 'max-lg:block max-lg:py-3',
    cell: 'max-lg:flex max-lg:min-w-0 max-lg:items-center max-lg:justify-between max-lg:gap-4 max-lg:px-0 max-lg:py-1.5 max-lg:text-right max-lg:[overflow-wrap:anywhere] max-lg:before:whitespace-normal max-lg:before:text-left max-lg:before:font-mono max-lg:before:font-normal max-lg:before:[overflow-wrap:normal] max-lg:before:text-xs max-lg:before:uppercase max-lg:before:tracking-[0.12em] max-lg:before:text-ink-muted max-lg:before:content-[attr(data-label)]',
  },
}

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
  stackBelow = 'md',
}: DataTableProps<Row>) {
  if (error !== null) {
    return <ErrorState message={error.message} onRetry={onRetry} />
  }

  if (!isPending && rows?.length === 0) {
    return <>{empty}</>
  }

  const stack = STACK_CLASSES[stackBelow]
  const cellClass = `px-3 py-5 first:pl-0 last:pr-0 ${stack.cell}`

  return (
    <div className={`relative ${stack.wrapper}`}>
      <table aria-busy={isPending} className={`w-full border-collapse ${stack.table}`}>
        <caption className="sr-only">{caption}</caption>
        <thead className={stack.thead}>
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
        <tbody className={`${stack.tbody} ${isStale ? 'opacity-60 transition-opacity' : 'transition-opacity'}`}>
          {isPending || rows === undefined
            ? Array.from({ length: SKELETON_ROWS }, (_, index) => (
                <tr key={index} className={`border-b border-line ${stack.row}`}>
                  {columns.map((column) => (
                    <td key={column.key} className={cellClass}>
                      <Skeleton className="h-4 w-full" />
                    </td>
                  ))}
                </tr>
              ))
            : rows.map((row, index) => (
                <tr key={rowKey(row, index)} className={`border-b border-line ${stack.row}`}>
                  {columns.map((column) => (
                    <td
                      key={column.key}
                      data-label={column.headerHidden === true ? undefined : column.header}
                      className={`align-middle ${cellClass} ${alignClass(column.align)} ${column.className ?? ''}`}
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
