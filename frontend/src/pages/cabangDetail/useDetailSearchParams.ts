import { useCallback } from 'react'
import { useSearchParams } from 'react-router'

export type DetailTab = 'ranking' | 'catatan'

export const MAX_SEARCH_LENGTH = 100
const MAX_PAGE = 1_000_000
const PAGE_PATTERN = /^[1-9][0-9]*$/
const FIRST_PAGE = 1
const DEFAULT_TAB: DetailTab = 'ranking'

type Changes = {
  tab?: DetailTab
  q?: string
  page?: number
}

function parsePage(raw: string | null): number {
  if (raw === null || !PAGE_PATTERN.test(raw)) {
    return FIRST_PAGE
  }

  return Math.min(Number(raw), MAX_PAGE)
}

function parseTab(raw: string | null): DetailTab {
  return raw === 'catatan' ? 'catatan' : DEFAULT_TAB
}

function parseQ(raw: string | null): string {
  return (raw ?? '').trim().slice(0, MAX_SEARCH_LENGTH)
}

function setOrDelete(params: URLSearchParams, key: string, value: string, defaultValue: string): void {
  if (value === defaultValue) {
    params.delete(key)
  } else {
    params.set(key, value)
  }
}

export function useDetailSearchParams() {
  const [searchParams, setSearchParams] = useSearchParams()
  const tab = parseTab(searchParams.get('tab'))
  const q = parseQ(searchParams.get('q'))
  const page = parsePage(searchParams.get('page'))

  const update = useCallback(
    (changes: Changes, replace: boolean) => {
      setSearchParams(
        (current) => {
          const next = new URLSearchParams(current)
          if (changes.tab !== undefined) {
            setOrDelete(next, 'tab', changes.tab, DEFAULT_TAB)
          }
          if (changes.q !== undefined) {
            setOrDelete(next, 'q', changes.q, '')
          }
          if (changes.page !== undefined) {
            setOrDelete(next, 'page', String(changes.page), String(FIRST_PAGE))
          }

          return next
        },
        { replace },
      )
    },
    [setSearchParams],
  )

  const setTab = useCallback(
    (nextTab: DetailTab) => {
      update({ tab: nextTab, page: FIRST_PAGE }, false)
    },
    [update],
  )

  const setQ = useCallback(
    (nextQ: string) => {
      update({ q: parseQ(nextQ), page: FIRST_PAGE }, true)
    },
    [update],
  )

  const setPage = useCallback(
    (nextPage: number) => {
      update({ page: nextPage }, false)
    },
    [update],
  )

  return { tab, q, page, setTab, setQ, setPage }
}
