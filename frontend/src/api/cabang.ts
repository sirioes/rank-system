import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { getJson, postForm } from './client'
import { queryKeys } from './queryKeys'
import type { CabangList, DetailCabang } from './types'

export type UnggahCabangInput = {
  file: File
  nama: string
  timpa: boolean
}

function toUploadForm({ file, nama, timpa }: UnggahCabangInput): FormData {
  const form = new FormData()
  form.append('file', file)
  form.append('nama', nama)
  form.append('timpa', timpa ? '1' : '0')

  return form
}

export function useCabangList() {
  return useQuery({
    queryKey: [...queryKeys.cabang, 'list'],
    queryFn: ({ signal }) => getJson<CabangList>('/cabang', signal),
  })
}

export function useUnggahCabang() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (input: UnggahCabangInput) => postForm<DetailCabang>('/cabang', toUploadForm(input)),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: queryKeys.cabang })
      void queryClient.invalidateQueries({ queryKey: queryKeys.dashboard })
    },
  })
}
