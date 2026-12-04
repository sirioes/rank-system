type SkeletonProps = {
  className?: string
  inline?: boolean
}

export function Skeleton({ className = '', inline = false }: SkeletonProps) {
  const display = inline ? 'inline-block align-middle' : 'block'

  return <span aria-hidden="true" className={`${display} animate-pulse rounded-md bg-line ${className}`} />
}
