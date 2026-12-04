import type { ReactNode } from 'react'

type PageHeadingProps = {
  title: string
  subtitle: ReactNode
  actions?: ReactNode
}

export function PageHeading({ title, subtitle, actions }: PageHeadingProps) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-4 pt-4">
      <div>
        <h1 className="text-[2rem] font-bold leading-tight text-ink">{title}</h1>
        <p className="mt-1 text-ink-muted">{subtitle}</p>
      </div>
      {actions !== undefined && <div className="flex flex-wrap gap-3">{actions}</div>}
    </div>
  )
}
