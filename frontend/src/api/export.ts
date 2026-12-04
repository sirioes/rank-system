import { useMutation } from '@tanstack/react-query'
import { downloadXlsx } from './download'

type OnError = (error: Error) => void

export function useUnduhCabang(id: string, onError: OnError) {
  return useMutation({
    mutationFn: () => downloadXlsx(`/cabang/${id}/export.xlsx`),
    onError,
  })
}

export function useGabung(onError: OnError) {
  return useMutation({
    mutationFn: () => downloadXlsx('/gabungan/export.xlsx'),
    onError,
  })
}
