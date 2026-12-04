import type { ButtonHTMLAttributes } from 'react'
import { type PillVariant, pillClass } from './pillStyles'

type PillButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: PillVariant
}

export function PillButton({ variant = 'primary', type = 'button', className = '', ...props }: PillButtonProps) {
  return <button type={type} className={`${pillClass(variant)} ${className}`} {...props} />
}
