import type { LucideIcon } from 'lucide-react'
import { Skeleton } from './Skeleton'

export type StatTone = 'mint' | 'yellow' | 'green' | 'teal'

const TONE_CLASSES: Record<StatTone, string> = {
  mint: 'bg-mint text-ink',
  yellow: 'bg-yellow text-ink',
  green: 'bg-green text-on-accent',
  teal: 'bg-teal text-on-accent',
}

const MEDIUM_VALUE_LENGTH = 9
const LONG_VALUE_LENGTH = 13

function valueSizeClass(value: string): string {
  if (value.length > LONG_VALUE_LENGTH) {
    return 'text-xl'
  }
  if (value.length > MEDIUM_VALUE_LENGTH) {
    return 'text-[1.75rem]'
  }

  return 'text-4xl'
}

type StatCardProps = {
  label: string
  value: string
  prefix?: string
  caption: string
  icon: LucideIcon
  tone: StatTone
  loading?: boolean
}

export function StatCard({ label, value, prefix, caption, icon: Icon, tone, loading = false }: StatCardProps) {
  return (
    <section aria-busy={loading} className="flex min-w-0 flex-col gap-5 rounded-panel bg-card p-6 shadow-panel">
      <div className="flex items-start justify-between gap-3">
        <h2 className="font-mono text-xs uppercase tracking-[0.12em] text-ink-muted">{label}</h2>
        <span className={`flex size-10 shrink-0 items-center justify-center rounded-tile ${TONE_CLASSES[tone]}`}>
          <Icon aria-hidden="true" size={20} strokeWidth={2} />
        </span>
      </div>
      <div>
        {loading ? (
          <Skeleton className="h-10 w-3/4" />
        ) : (
          <p className="flex h-10 items-baseline gap-2 whitespace-nowrap font-mono font-bold tabular-nums leading-10 text-ink">
            {prefix !== undefined && <span className="shrink-0 text-lg font-normal text-ink-muted">{prefix}</span>}
            <span className={valueSizeClass(value)}>{value}</span>
          </p>
        )}
        <p className="mt-2 text-sm text-ink-muted">{caption}</p>
      </div>
    </section>
  )
}
