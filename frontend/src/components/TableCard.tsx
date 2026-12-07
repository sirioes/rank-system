import type { ReactNode } from 'react'

type TableCardProps = {
  title: string
  badge?: ReactNode
  children: ReactNode
}

export function TableCard({ title, badge, children }: TableCardProps) {
  return (
    <section className="rounded-panel bg-card p-5 shadow-panel sm:p-8">
      <div className="mb-4 flex items-center justify-between gap-4 sm:mb-6">
        <h2 className="text-xl font-bold text-ink">{title}</h2>
        {badge}
      </div>
      {children}
    </section>
  )
}
