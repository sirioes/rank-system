import { type ReactNode, useEffect } from 'react'

const LOCK_CLASS = 'overflow-hidden'

let activeLocks = 0

export function RemoveScroll({ children }: { children: ReactNode }) {
  useEffect(() => {
    activeLocks += 1
    document.body.classList.add(LOCK_CLASS)

    return () => {
      activeLocks -= 1
      if (activeLocks === 0) {
        document.body.classList.remove(LOCK_CLASS)
      }
    }
  }, [])

  return children
}
