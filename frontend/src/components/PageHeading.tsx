import type { ReactNode } from 'react'

type PageHeadingProps = {
  title: string
  subtitle: ReactNode
  actions?: ReactNode
}

export function PageHeading({ title, subtitle, actions }: PageHeadingProps) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-4 pt-2 sm:pt-4">
      <div className="min-w-0">
        <h1 className="text-2xl font-bold leading-tight text-ink [overflow-wrap:anywhere] sm:text-[2rem]">{title}</h1>
        <p className="mt-1 text-ink-muted [overflow-wrap:anywhere]">{subtitle}</p>
      </div>
      {actions !== undefined && <div className="flex w-full flex-wrap gap-3 sm:w-auto [&>*]:flex-1 sm:[&>*]:flex-none">{actions}</div>}
    </div>
  )
}
