import { type Query, keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ApiError, deleteRequest, getJson, postForm } from './client'
import { queryKeys } from './queryKeys'
import type { CabangList, CatatanList, DetailCabang, Ranking } from './types'

export const PAGE_SIZE = 50

export const CABANG_TIDAK_DITEMUKAN = 'CABANG_TIDAK_DITEMUKAN'
const CABANG_ID_KEY_INDEX = 2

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

function pageQuery(page: number, q = ''): string {
  const params = new URLSearchParams()
  if (q !== '') {
    params.set('q', q)
  }
  params.set('page', String(page))
  params.set('page_size', String(PAGE_SIZE))

  return params.toString()
}

export function useCabangDetail(id: string, enabled = true) {
  return useQuery({
    queryKey: [...queryKeys.cabang, 'detail', id],
    queryFn: ({ signal }) => getJson<DetailCabang>(`/cabang/${id}`, signal),
    enabled,
  })
}

export function useRanking(id: string, q: string, page: number) {
  return useQuery({
    queryKey: [...queryKeys.cabang, 'ranking', id, q, page],
    queryFn: ({ signal }) => getJson<Ranking>(`/cabang/${id}/ranking?${pageQuery(page, q)}`, signal),
    placeholderData: keepPreviousData,
  })
}

export function useCatatan(id: string, page: number) {
  return useQuery({
    queryKey: [...queryKeys.cabang, 'catatan', id, page],
    queryFn: ({ signal }) => getJson<CatatanList>(`/cabang/${id}/catatan?${pageQuery(page)}`, signal),
    placeholderData: keepPreviousData,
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

function ignoreAlreadyDeleted(error: unknown): void {
  if (!(error instanceof ApiError && error.code === CABANG_TIDAK_DITEMUKAN)) {
    throw error
  }
}

function belongsTo(id: string) {
  return (query: Query) => query.queryKey[CABANG_ID_KEY_INDEX] === id
}

export function useHapusCabang() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: number) => deleteRequest(`/cabang/${String(id)}`).catch(ignoreAlreadyDeleted),
    onSuccess: (_, id) => {
      const isDeleted = belongsTo(String(id))
      queryClient.removeQueries({ queryKey: queryKeys.cabang, type: 'inactive', predicate: isDeleted })
      void queryClient.invalidateQueries({ queryKey: queryKeys.cabang, predicate: (query) => !isDeleted(query) })
      void queryClient.invalidateQueries({ queryKey: queryKeys.dashboard })
    },
  })
}
