export type PillVariant = 'primary' | 'outline' | 'danger' | 'danger-solid'

const BASE_CLASSES =
  'inline-flex items-center justify-center gap-2 text-center sm:whitespace-nowrap rounded-full border px-4 py-3 font-mono text-xs font-bold uppercase tracking-[0.1em] sm:px-5 sm:tracking-[0.16em] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal disabled:cursor-not-allowed disabled:opacity-50'

const VARIANT_CLASSES: Record<PillVariant, string> = {
  primary: 'border-teal bg-teal text-on-accent hover:brightness-110',
  outline: 'border-teal-ink text-teal-ink hover:bg-teal-ink/10',
  danger: 'border-danger text-danger hover:bg-danger/10',
  'danger-solid': 'border-danger bg-danger text-on-accent hover:brightness-110',
}

export function pillClass(variant: PillVariant): string {
  return `${BASE_CLASSES} ${VARIANT_CLASSES[variant]}`
}
