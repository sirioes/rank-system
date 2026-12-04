import { LoaderCircle } from 'lucide-react'
import type { ReactNode } from 'react'

export function PendingLabel({ children }: { children: ReactNode }) {
  return (
    <>
      <LoaderCircle aria-hidden="true" size={16} className="animate-spin" />
      {children}
    </>
  )
}
