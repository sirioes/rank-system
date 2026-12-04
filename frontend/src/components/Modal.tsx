import * as Dialog from '@radix-ui/react-dialog'
import { X } from 'lucide-react'
import type { ReactNode } from 'react'

type ModalProps = {
  open: boolean
  onOpenChange: (open: boolean) => void
  children: ReactNode
}

export function Modal({ open, onOpenChange, children }: ModalProps) {
  return (
    <Dialog.Root open={open} onOpenChange={onOpenChange}>
      <Dialog.Portal>
        <Dialog.Overlay className="fixed inset-0 z-40 bg-ink/40" />
        {children}
      </Dialog.Portal>
    </Dialog.Root>
  )
}

type ModalPanelProps = {
  title: ReactNode
  pending: boolean
  children: ReactNode
}

export function ModalPanel({ title, pending, children }: ModalPanelProps) {
  const blockWhilePending = (event: Event) => {
    if (pending) {
      event.preventDefault()
    }
  }

  return (
    <Dialog.Content
      aria-busy={pending}
      onEscapeKeyDown={blockWhilePending}
      onInteractOutside={blockWhilePending}
      className="fixed left-1/2 top-1/2 z-40 max-h-[calc(100vh-3rem)] w-[min(32rem,calc(100vw-3rem))] -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-panel bg-card p-8 shadow-panel focus:outline-none"
    >
      <div className="mb-6 flex items-start justify-between gap-4">
        <Dialog.Title className="text-xl font-bold text-ink [overflow-wrap:anywhere]">{title}</Dialog.Title>
        <Dialog.Close
          aria-label="Tutup"
          disabled={pending}
          className="rounded-sm text-ink-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal disabled:cursor-not-allowed disabled:opacity-50"
        >
          <X aria-hidden="true" size={20} />
        </Dialog.Close>
      </div>
      {children}
    </Dialog.Content>
  )
}
