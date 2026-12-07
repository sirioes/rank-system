type StatusBadgeProps = {
  tone: 'success' | 'warning'
  children: string
}

const TONE_CLASSES = {
  success: 'bg-green',
  warning: 'bg-warning',
}

export function StatusBadge({ tone, children }: StatusBadgeProps) {
  return (
    <span
      className={`inline-flex items-center gap-2 rounded-full sm:whitespace-nowrap px-3 py-1 text-sm font-semibold text-on-accent ${TONE_CLASSES[tone]}`}
    >
      <span aria-hidden="true" className="size-1.5 rounded-full bg-on-accent" />
      {children}
    </span>
  )
}
