import type { ReactNode } from 'react'

type TableCardProps = {
  title: string
  badge?: ReactNode
  children: ReactNode
}

export function TableCard({ title, badge, children }: TableCardProps) {
  return (
    <section className="rounded-panel bg-card p-8 shadow-panel">
      <div className="mb-6 flex items-center justify-between gap-4">
        <h2 className="text-xl font-bold text-ink">{title}</h2>
        {badge}
      </div>
      {children}
    </section>
  )
}
