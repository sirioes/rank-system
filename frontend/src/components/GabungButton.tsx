import { Layers, LoaderCircle } from 'lucide-react'
import { useId } from 'react'
import { errorMessage } from '../api/client'
import { useGabung } from '../api/export'
import { PillButton } from './PillButton'
import { useToast } from './toast/toastContext'

const MIN_CABANG_GABUNG = 2
const HINT = 'Unggah minimal 2 cabang untuk digabung'

export function GabungButton({ cabangCount }: { cabangCount: number | undefined }) {
  const showToast = useToast()
  const gabung = useGabung((error) => {
    showToast(errorMessage(error), 'error')
  })
  const hintId = useId()
  const tooFew = cabangCount !== undefined && cabangCount < MIN_CABANG_GABUNG

  return (
    <span title={tooFew ? HINT : undefined} className="inline-flex">
      <PillButton
        variant="outline"
        className="flex-1"
        disabled={cabangCount === undefined || tooFew || gabung.isPending}
        aria-describedby={tooFew ? hintId : undefined}
        onClick={() => {
          gabung.mutate()
        }}
      >
        {gabung.isPending ? (
          <>
            <LoaderCircle aria-hidden="true" size={16} className="animate-spin" />
            Menggabung…
          </>
        ) : (
          <>
            <Layers aria-hidden="true" size={16} />
            Gabung
          </>
        )}
      </PillButton>
      {tooFew && (
        <span id={hintId} className="sr-only">
          {HINT}
        </span>
      )}
    </span>
  )
}
