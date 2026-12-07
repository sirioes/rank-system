import { X } from 'lucide-react'
import { type ReactNode, useCallback, useEffect, useRef, useState } from 'react'
import { type ShowToast, ToastContext, type ToastTone } from './toastContext'

const DISMISS_AFTER_MS = 6000

const DOT_CLASSES: Record<ToastTone, string> = {
  success: 'bg-green',
  warning: 'bg-warning',
  error: 'bg-danger',
}

type Toast = {
  id: number
  message: string
  tone: ToastTone
}

function ToastItem({ toast, onDismiss }: { toast: Toast; onDismiss: (id: number) => void }) {
  useEffect(() => {
    const timer = window.setTimeout(() => {
      onDismiss(toast.id)
    }, DISMISS_AFTER_MS)

    return () => {
      window.clearTimeout(timer)
    }
  }, [toast.id, onDismiss])

  return (
    <li
      className="flex items-start gap-3 rounded-tile bg-pill-dark px-4 py-3 text-sm text-on-accent shadow-panel"
    >
      <span aria-hidden="true" className={`mt-1.5 size-2 shrink-0 rounded-full ${DOT_CLASSES[toast.tone]}`} />
      <p className="flex-1">{toast.message}</p>
      <button
        type="button"
        aria-label="Tutup notifikasi"
        onClick={() => {
          onDismiss(toast.id)
        }}
        className="rounded-sm opacity-80 hover:opacity-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mint"
      >
        <X aria-hidden="true" size={16} />
      </button>
    </li>
  )
}

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([])
  const nextId = useRef(0)

  const dismiss = useCallback((id: number) => {
    setToasts((current) => current.filter((toast) => toast.id !== id))
  }, [])

  const show = useCallback<ShowToast>((message, tone = 'success') => {
    nextId.current += 1
    const id = nextId.current
    setToasts((current) => [...current, { id, message, tone }])
  }, [])

  return (
    <ToastContext value={show}>
      {children}
      <ol
        aria-live="polite"
        aria-label="Notifikasi"
        className="fixed inset-x-4 bottom-4 z-50 flex sm:inset-x-auto sm:bottom-6 sm:right-6 sm:w-[min(24rem,calc(100vw-3rem))] flex-col gap-3"
      >
        {toasts.map((toast) => (
          <ToastItem key={toast.id} toast={toast} onDismiss={dismiss} />
        ))}
      </ol>
    </ToastContext>
  )
}
