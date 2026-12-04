import { createContext, useContext } from 'react'

export type ToastTone = 'success' | 'warning' | 'error'

export type ShowToast = (message: string, tone?: ToastTone) => void

export const ToastContext = createContext<ShowToast | null>(null)

export function useToast(): ShowToast {
  const showToast = useContext(ToastContext)
  if (showToast === null) {
    throw new Error('useToast harus dipakai di dalam ToastProvider.')
  }

  return showToast
}
