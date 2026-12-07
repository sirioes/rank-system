import * as Dialog from '@radix-ui/react-dialog'
import { Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useCabangDetail, useHapusCabang } from '../api/cabang'
import { errorMessage } from '../api/client'
import type { DetailCabang } from '../api/types'
import { formatAngka } from '../lib/format'
import { Modal, ModalPanel } from './Modal'
import { PendingLabel } from './PendingLabel'
import { PillButton } from './PillButton'
import { Skeleton } from './Skeleton'

export type CabangTarget = Pick<DetailCabang, 'id' | 'nama' | 'guide'> & Partial<Pick<DetailCabang, 'rows_ok'>>

type HapusCabangDialogProps = {
  cabang: CabangTarget | null
  onClose: () => void
  onDeleted: (cabang: CabangTarget) => void
}

function HapusCabangContent({ cabang, onClose, onDeleted }: HapusCabangDialogProps & { cabang: CabangTarget }) {
  const hapus = useHapusCabang()
  const detail = useCabangDetail(String(cabang.id), cabang.rows_ok === undefined)
  const baris = cabang.rows_ok ?? detail.data?.rows_ok
  const [error, setError] = useState<string | null>(null)
  const pending = hapus.isPending

  const konfirmasi = () => {
    setError(null)
    hapus.mutate(cabang.id, {
      onSuccess: () => {
        onClose()
        onDeleted(cabang)
      },
      onError: (caught) => {
        setError(errorMessage(caught))
      },
    })
  }

  return (
    <ModalPanel title={`Hapus cabang '${cabang.nama}'?`} pending={pending}>
      <div className="flex flex-col gap-6">
        <Dialog.Description className="text-ink">
          {`${formatAngka(cabang.guide)} guide dan `}
          {baris !== undefined ? (
            formatAngka(baris)
          ) : detail.error === null ? (
            <Skeleton inline className="h-4 w-12" />
          ) : (
            'seluruh'
          )}
          {' baris data akan dihapus permanen dan tidak dapat dikembalikan.'}
        </Dialog.Description>
        {baris === undefined && detail.error !== null && (
          <p className="flex flex-wrap items-center gap-2 text-sm text-ink-muted">
            Jumlah baris tidak dapat dimuat.
            <button
              type="button"
              onClick={() => void detail.refetch()}
              className="rounded-sm font-semibold text-teal-ink underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal"
            >
              Coba lagi
            </button>
          </p>
        )}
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
          <PillButton variant="danger-solid" disabled={pending} onClick={konfirmasi}>
            {pending ? (
              <PendingLabel>Menghapus…</PendingLabel>
            ) : (
              <>
                <Trash2 aria-hidden="true" size={16} />
                Hapus
              </>
            )}
          </PillButton>
        </div>
      </div>
    </ModalPanel>
  )
}

export function HapusCabangDialog({ cabang, onClose, onDeleted }: HapusCabangDialogProps) {
  return (
    <Modal
      open={cabang !== null}
      onOpenChange={(open) => {
        if (!open) {
          onClose()
        }
      }}
    >
      {cabang !== null && <HapusCabangContent cabang={cabang} onClose={onClose} onDeleted={onDeleted} />}
    </Modal>
  )
}
