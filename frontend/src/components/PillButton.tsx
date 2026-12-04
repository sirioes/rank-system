import type { ButtonHTMLAttributes } from 'react'

export type PillVariant = 'primary' | 'outline' | 'danger' | 'danger-solid'

const VARIANT_CLASSES: Record<PillVariant, string> = {
  primary: 'border-teal bg-teal text-on-accent hover:brightness-110',
  outline: 'border-teal-ink text-teal-ink hover:bg-teal-ink/10',
  danger: 'border-danger text-danger hover:bg-danger/10',
  'danger-solid': 'border-danger bg-danger text-on-accent hover:brightness-110',
}

type PillButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: PillVariant
}

export function PillButton({ variant = 'primary', type = 'button', className = '', ...props }: PillButtonProps) {
  return (
    <button
      type={type}
      className={`inline-flex items-center justify-center gap-2 rounded-full border px-5 py-3 font-mono text-xs font-bold uppercase tracking-[0.16em] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal disabled:cursor-not-allowed disabled:opacity-50 ${VARIANT_CLASSES[variant]} ${className}`}
      {...props}
    />
  )
}
