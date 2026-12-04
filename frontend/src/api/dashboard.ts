import { useQuery } from '@tanstack/react-query'
import { getJson } from './client'
import { queryKeys } from './queryKeys'
import type { DashboardSummary } from './types'

export function useDashboardSummary() {
  return useQuery({
    queryKey: [...queryKeys.dashboard, 'summary'],
    queryFn: ({ signal }) => getJson<DashboardSummary>('/dashboard/summary', signal),
  })
}
