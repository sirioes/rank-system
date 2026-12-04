import { PillButton } from './PillButton'

type ErrorStateProps = {
  message: string
  onRetry: () => void
}

export function ErrorState({ message, onRetry }: ErrorStateProps) {
  return (
    <div role="alert" className="flex flex-col items-center gap-4 py-10 text-center">
      <p className="text-ink">{message}</p>
      <PillButton variant="outline" onClick={onRetry}>
        Coba lagi
      </PillButton>
    </div>
  )
}
