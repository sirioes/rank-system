import { act, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { ToastProvider } from './ToastProvider'
import { useToast } from './toastContext'

function Trigger() {
  const showToast = useToast()

  return (
    <>
      <button
        type="button"
        onClick={() => {
          showToast('Berhasil disimpan.')
        }}
      >
        Sukses
      </button>
      <button
        type="button"
        onClick={() => {
          showToast('Gagal menyimpan.', 'error')
        }}
      >
        Gagal
      </button>
    </>
  )
}

function renderTrigger() {
  render(
    <ToastProvider>
      <Trigger />
    </ToastProvider>,
  )
}

afterEach(() => {
  vi.useRealTimers()
})

describe('ToastProvider', () => {
  it('menampilkan toast di live region', async () => {
    renderTrigger()

    await userEvent.click(screen.getByRole('button', { name: 'Sukses' }))
    await userEvent.click(screen.getByRole('button', { name: 'Gagal' }))

    const region = screen.getByRole('list', { name: 'Notifikasi' })
    expect(region).toHaveAttribute('aria-live', 'polite')
    expect(region).toHaveTextContent('Berhasil disimpan.')
    expect(region).toHaveTextContent('Gagal menyimpan.')
  })

  it('dapat ditutup manual', async () => {
    renderTrigger()

    await userEvent.click(screen.getByRole('button', { name: 'Sukses' }))
    await userEvent.click(screen.getByRole('button', { name: 'Tutup notifikasi' }))

    expect(screen.queryByText('Berhasil disimpan.')).not.toBeInTheDocument()
  })

  it('hilang otomatis', () => {
    vi.useFakeTimers()
    renderTrigger()

    act(() => {
      screen.getByRole('button', { name: 'Sukses' }).click()
    })
    expect(screen.getByText('Berhasil disimpan.')).toBeInTheDocument()

    act(() => {
      vi.advanceTimersByTime(6000)
    })
    expect(screen.queryByText('Berhasil disimpan.')).not.toBeInTheDocument()
  })
})
