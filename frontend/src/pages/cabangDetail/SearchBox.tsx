import { useEffect, useRef, useState } from 'react'
import { MAX_SEARCH_LENGTH } from './useDetailSearchParams'

const SEARCH_DEBOUNCE_MS = 300

type SearchBoxProps = {
  q: string
  onSearch: (q: string) => void
}

export function SearchBox({ q, onSearch }: SearchBoxProps) {
  const [input, setInput] = useState(q)
  const [syncedQ, setSyncedQ] = useState(q)
  const timer = useRef<number | undefined>(undefined)
  const latestQ = useRef(q)

  if (q !== syncedQ) {
    setSyncedQ(q)
    if (q !== input.trim()) {
      setInput(q)
    }
  }

  useEffect(() => {
    latestQ.current = q
    window.clearTimeout(timer.current)
  }, [q])

  useEffect(
    () => () => {
      window.clearTimeout(timer.current)
    },
    [],
  )

  const handleChange = (value: string) => {
    setInput(value)
    window.clearTimeout(timer.current)
    timer.current = window.setTimeout(() => {
      const trimmed = value.trim()
      if (trimmed !== latestQ.current) {
        onSearch(trimmed)
      }
    }, SEARCH_DEBOUNCE_MS)
  }

  return (
    <div className="flex w-full flex-col gap-2 sm:w-80">
      <label htmlFor="cari-guide" className="font-mono text-xs uppercase tracking-[0.12em] text-ink-muted">
        Cari telp atau nama
      </label>
      <input
        id="cari-guide"
        type="search"
        value={input}
        maxLength={MAX_SEARCH_LENGTH}
        placeholder="mis. 0812 atau Contoh"
        onChange={(event) => {
          handleChange(event.target.value)
        }}
        className="rounded-full border border-line bg-card px-5 py-3 text-ink placeholder:text-ink-muted focus-visible:border-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal"
      />
    </div>
  )
}
