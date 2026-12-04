import * as Dialog from '@radix-ui/react-dialog'
import { FileSpreadsheet, LoaderCircle, Upload, X } from 'lucide-react'
import { type ChangeEvent, type DragEvent, type SubmitEvent, useState } from 'react'
import { type UnggahCabangInput, useUnggahCabang } from '../api/cabang'
import { ApiError } from '../api/client'
import type { DetailCabang } from '../api/types'
import { formatAngka } from '../lib/format'
import { MAX_UPLOAD_MB, XLSX_EXTENSION, namaFromFilename, validateUploadFile } from '../lib/uploadFile'
import { PillButton } from './PillButton'

const CABANG_SUDAH_ADA = 'CABANG_SUDAH_ADA'
const KILOBYTE = 1024

type UploadDialogProps = {
  open: boolean
  onOpenChange: (open: boolean) => void
  onUploaded: (cabang: DetailCabang) => void
}

type Step = 'form' | 'confirm-timpa'

function formatUkuran(bytes: number): string {
  return `${formatAngka(Math.ceil(bytes / KILOBYTE))} KB`
}

function Dropzone({ file, disabled, onSelect }: { file: File | null; disabled: boolean; onSelect: (file: File) => void }) {
  const [dragging, setDragging] = useState(false)

  const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
    const selected = event.target.files?.[0]
    if (selected !== undefined) {
      onSelect(selected)
    }
    event.target.value = ''
  }

  const handleDrop = (event: DragEvent<HTMLLabelElement>) => {
    event.preventDefault()
    setDragging(false)
    const dropped = event.dataTransfer.files[0]
    if (!disabled && dropped !== undefined) {
      onSelect(dropped)
    }
  }

  return (
    <label
      onDragOver={(event) => {
        event.preventDefault()
        if (!disabled) {
          setDragging(true)
        }
      }}
      onDragLeave={(event) => {
        if (!(event.relatedTarget instanceof Node && event.currentTarget.contains(event.relatedTarget))) {
          setDragging(false)
        }
      }}
      onDrop={handleDrop}
      className={`flex cursor-pointer flex-col items-center gap-2 rounded-tile border-2 border-dashed px-6 py-8 text-center transition has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-teal ${dragging ? 'border-teal bg-mint/10' : 'border-line'}`}
    >
      <input
        type="file"
        accept={XLSX_EXTENSION}
        disabled={disabled}
        onChange={handleChange}
        className="sr-only"
      />
      {file === null ? (
        <>
          <Upload aria-hidden="true" size={24} className="text-teal-ink" />
          <span className="font-bold text-ink">Seret file ke sini atau klik untuk memilih</span>
          <span className="text-sm text-ink-muted">{`Format .xlsx, maksimal ${String(MAX_UPLOAD_MB)} MB.`}</span>
        </>
      ) : (
        <>
          <FileSpreadsheet aria-hidden="true" size={24} className="text-teal-ink" />
          <span className="font-mono text-sm font-bold text-ink [overflow-wrap:anywhere]">{file.name}</span>
          <span className="text-sm text-ink-muted">{`${formatUkuran(file.size)} · klik untuk mengganti`}</span>
        </>
      )}
    </label>
  )
}

function UploadDialogContent({ onClose, onUploaded }: { onClose: () => void; onUploaded: UploadDialogProps['onUploaded'] }) {
  const unggah = useUnggahCabang()
  const [file, setFile] = useState<File | null>(null)
  const [nama, setNama] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [step, setStep] = useState<Step>('form')
  const pending = unggah.isPending

  const selectFile = (selected: File) => {
    const namaOtomatis = file === null ? '' : namaFromFilename(file.name)
    if (nama.trim() === '' || nama === namaOtomatis) {
      setNama(namaFromFilename(selected.name))
    }
    setFile(selected)
    setError(validateUploadFile(selected))
  }

  const kirim = (input: UnggahCabangInput) => {
    setError(null)
    unggah.mutate(input, {
      onSuccess: (cabang) => {
        onUploaded(cabang)
        onClose()
      },
      onError: (caught) => {
        if (caught instanceof ApiError && caught.code === CABANG_SUDAH_ADA) {
          setStep('confirm-timpa')
          return
        }
        setStep('form')
        setError(caught.message)
      },
    })
  }

  const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (file === null) {
      setError('Pilih file Excel terlebih dahulu.')
      return
    }
    const fileError = validateUploadFile(file)
    if (fileError !== null) {
      setError(fileError)
      return
    }
    kirim({ file, nama: nama.trim(), timpa: false })
  }

  const namaTampil = nama.trim() !== '' ? nama.trim() : file === null ? '' : namaFromFilename(file.name)

  return (
    <Dialog.Content
      aria-busy={pending}
      onEscapeKeyDown={(event) => {
        if (pending) {
          event.preventDefault()
        }
      }}
      onInteractOutside={(event) => {
        if (pending) {
          event.preventDefault()
        }
      }}
      className="fixed left-1/2 top-1/2 z-40 max-h-[calc(100vh-3rem)] w-[min(32rem,calc(100vw-3rem))] -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-panel bg-card p-8 shadow-panel focus:outline-none"
    >
      <div className="mb-6 flex items-start justify-between gap-4">
        <Dialog.Title className="text-xl font-bold text-ink">
          {step === 'form' ? 'Unggah Cabang' : 'Cabang sudah ada'}
        </Dialog.Title>
        <Dialog.Close
          aria-label="Tutup"
          disabled={pending}
          className="rounded-sm text-ink-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal disabled:cursor-not-allowed disabled:opacity-50"
        >
          <X aria-hidden="true" size={20} />
        </Dialog.Close>
      </div>

      {step === 'form' ? (
        <form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
          <Dialog.Description className="text-sm text-ink-muted">
            Kolom yang dibutuhkan: nama, telp, total belanja.
          </Dialog.Description>
          <Dropzone file={file} disabled={pending} onSelect={selectFile} />
          <div className="flex flex-col gap-2">
            <label htmlFor="nama-cabang" className="font-mono text-xs uppercase tracking-[0.12em] text-ink-muted">
              Nama Cabang
            </label>
            <input
              id="nama-cabang"
              type="text"
              value={nama}
              maxLength={255}
              disabled={pending}
              onChange={(event) => {
                setNama(event.target.value)
              }}
              className="rounded-full border border-line bg-card px-5 py-3 text-ink focus-visible:border-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal disabled:opacity-50"
            />
          </div>
          {error !== null && (
            <p role="alert" className="text-sm font-semibold text-danger">
              {error}
            </p>
          )}
          <div className="flex justify-end gap-3">
            <Dialog.Close asChild>
              <PillButton variant="outline" disabled={pending}>
                Batal
              </PillButton>
            </Dialog.Close>
            <PillButton type="submit" disabled={pending}>
              {pending ? (
                <>
                  <LoaderCircle aria-hidden="true" size={16} className="animate-spin" />
                  Memproses…
                </>
              ) : (
                <>
                  <Upload aria-hidden="true" size={16} />
                  Unggah
                </>
              )}
            </PillButton>
          </div>
        </form>
      ) : (
        <div className="flex flex-col gap-6">
          <Dialog.Description className="text-ink">
            {`Cabang '${namaTampil}' sudah ada. Timpa dengan file ini?`}
          </Dialog.Description>
          <div className="flex justify-end gap-3">
            <PillButton
              variant="outline"
              disabled={pending}
              onClick={() => {
                setStep('form')
              }}
            >
              Batal
            </PillButton>
            <PillButton
              variant="danger-solid"
              disabled={pending || file === null}
              onClick={() => {
                if (file !== null) {
                  kirim({ file, nama: nama.trim(), timpa: true })
                }
              }}
            >
              {pending ? (
                <>
                  <LoaderCircle aria-hidden="true" size={16} className="animate-spin" />
                  Memproses…
                </>
              ) : (
                'Timpa'
              )}
            </PillButton>
          </div>
        </div>
      )}
    </Dialog.Content>
  )
}

export function UploadDialog({ open, onOpenChange, onUploaded }: UploadDialogProps) {
  return (
    <Dialog.Root open={open} onOpenChange={onOpenChange}>
      <Dialog.Portal>
        <Dialog.Overlay className="fixed inset-0 z-40 bg-ink/40" />
        <UploadDialogContent
          onClose={() => {
            onOpenChange(false)
          }}
          onUploaded={onUploaded}
        />
      </Dialog.Portal>
    </Dialog.Root>
  )
}
