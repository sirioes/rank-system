import { Download, LoaderCircle } from 'lucide-react'
import { errorMessage } from '../api/client'
import { useUnduhCabang } from '../api/export'
import { PillButton } from './PillButton'
import { useToast } from './toast/toastContext'

type UnduhButtonProps = {
  id: string
  nama: string
  withIcon?: boolean
}

export function UnduhButton({ id, nama, withIcon = false }: UnduhButtonProps) {
  const showToast = useToast()
  const unduh = useUnduhCabang(id, (error) => {
    showToast(errorMessage(error), 'error')
  })

  return (
    <PillButton
      variant="outline"
      aria-label={`Unduh rekap ${nama}`}
      disabled={unduh.isPending}
      onClick={() => {
        unduh.mutate()
      }}
    >
      {unduh.isPending ? (
        <>
          <LoaderCircle aria-hidden="true" size={16} className="animate-spin" />
          Mengunduh…
        </>
      ) : (
        <>
          {withIcon && <Download aria-hidden="true" size={16} />}
          Unduh
        </>
      )}
    </PillButton>
  )
}
