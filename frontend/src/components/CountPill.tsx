export function CountPill({ children }: { children: string }) {
  return (
    <span className="rounded-full bg-pill-dark px-3 py-1 font-mono text-xs font-bold text-on-accent">{children}</span>
  )
}
