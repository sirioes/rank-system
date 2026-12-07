import * as Dialog from '@radix-ui/react-dialog'
import { type SubmitEvent, useId, useState } from 'react'
import { KONFIRMASI_BERSIHKAN, useBersihkanData } from '../api/admin'
import { errorMessage } from '../api/client'
import { formatAngka } from '../lib/format'
import { Modal, ModalPanel } from './Modal'
import { PendingLabel } from './PendingLabel'
import { PillButton } from './PillButton'

type BersihkanDataDialogProps = {
  open: boolean
  onOpenChange: (open: boolean) => void
  cabangCount: number
  onCleared: () => void
}

type ContentProps = Pick<BersihkanDataDialogProps, 'cabangCount' | 'onCleared'> & {
  onClose: () => void
}

function BersihkanDataContent({ cabangCount, onClose, onCleared }: ContentProps) {
  const bersihkan = useBersihkanData()
  const inputId = useId()
  const [konfirmasi, setKonfirmasi] = useState('')
  const [error, setError] = useState<string | null>(null)
  const pending = bersihkan.isPending
  const cocok = konfirmasi === KONFIRMASI_BERSIHKAN

  const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!cocok || pending) {
      return
    }
    setError(null)
    bersihkan.mutate(konfirmasi, {
      onSuccess: () => {
        onClose()
        onCleared()
      },
      onError: (caught) => {
        setError(errorMessage(caught))
      },
    })
  }

  return (
    <ModalPanel title="Bersihkan seluruh data?" pending={pending}>
      <form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
        <Dialog.Description className="text-ink">
          {`${formatAngka(cabangCount)} cabang dan seluruh barisnya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`}
        </Dialog.Description>
        <div className="flex flex-col gap-2">
          <label htmlFor={inputId} className="text-sm text-ink-muted">
            {'Ketik '}
            <span className="font-mono font-bold text-ink">{KONFIRMASI_BERSIHKAN}</span>
            {' untuk melanjutkan.'}
          </label>
          <input
            id={inputId}
            type="text"
            value={konfirmasi}
            disabled={pending}
            autoComplete="off"
            autoCapitalize="off"
            spellCheck={false}
            onChange={(event) => {
              setKonfirmasi(event.target.value)
            }}
            className="rounded-full border border-line bg-card px-5 py-3 font-mono text-ink focus-visible:border-danger focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:opacity-50"
          />
        </div>
        {error !== null && (
          <p role="alert" className="text-sm font-semibold text-danger">
            {error}
          </p>
        )}
        <div className="flex flex-wrap justify-end gap-3 max-sm:[&>*]:flex-1">
          <Dialog.Close asChild>
            <PillButton variant="outline" disabled={pending}>
              Batal
            </PillButton>
          </Dialog.Close>
          <PillButton type="submit" variant="danger-solid" disabled={!cocok || pending}>
            {pending ? <PendingLabel>Menghapus…</PendingLabel> : KONFIRMASI_BERSIHKAN}
          </PillButton>
        </div>
      </form>
    </ModalPanel>
  )
}

export function BersihkanDataDialog({ open, onOpenChange, cabangCount, onCleared }: BersihkanDataDialogProps) {
  return (
    <Modal open={open} onOpenChange={onOpenChange}>
      <BersihkanDataContent
        cabangCount={cabangCount}
        onClose={() => {
          onOpenChange(false)
        }}
        onCleared={onCleared}
      />
    </Modal>
  )
}
