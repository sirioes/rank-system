import { useMutation, useQueryClient } from '@tanstack/react-query'
import { postJson } from './client'
import { queryKeys } from './queryKeys'
import type { HasilBersihkan } from './types'

export const KONFIRMASI_BERSIHKAN = 'HAPUS SEMUA'

export function useBersihkanData() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (konfirmasi: string) => postJson<HasilBersihkan>('/admin/bersihkan-data', { konfirmasi }),
    onSuccess: () => {
      queryClient.removeQueries({ queryKey: queryKeys.cabang, type: 'inactive' })
      void queryClient.invalidateQueries({ queryKey: queryKeys.cabang })
      void queryClient.invalidateQueries({ queryKey: queryKeys.dashboard })
    },
  })
}
