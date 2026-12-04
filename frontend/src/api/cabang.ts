import { useQuery } from '@tanstack/react-query'
import { getJson } from './client'
import { queryKeys } from './queryKeys'
import type { CabangList } from './types'

export function useCabangList() {
  return useQuery({
    queryKey: [...queryKeys.cabang, 'list'],
    queryFn: ({ signal }) => getJson<CabangList>('/cabang', signal),
  })
}
