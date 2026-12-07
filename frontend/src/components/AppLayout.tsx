import type { ReactNode } from 'react'
import { Link } from 'react-router'

export function AppLayout({ children }: { children: ReactNode }) {
  return (
    <div className="mx-auto max-w-[1200px] px-4 pb-12 sm:px-6 sm:pb-16">
      <header className="py-5 sm:py-6">
        <Link
          to="/"
          className="rounded-sm font-mono text-xs font-bold uppercase tracking-[0.2em] text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal"
        >
          Rekap Belanja
        </Link>
      </header>
      <main className="flex flex-col gap-4 sm:gap-6">{children}</main>
    </div>
  )
}
