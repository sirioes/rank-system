import { render, screen } from '@testing-library/react'
import { type Column, DataTable } from './DataTable'

type Baris = { telp: string; total: string }

const COLUMNS: Column<Baris>[] = [
  { key: 'telp', header: 'Telp', render: (row) => row.telp },
  { key: 'total', header: 'Total Belanja', render: (row) => row.total },
  { key: 'aksi', header: 'Aksi', headerHidden: true, render: () => 'aksi' },
]

describe('DataTable', () => {
  it('memberi label kolom pada setiap sel untuk tampilan bertumpuk', () => {
    render(
      <DataTable
        caption="Contoh"
        columns={COLUMNS}
        rows={[{ telp: '081200000001', total: 'Rp 5.000' }]}
        rowKey={(row) => row.telp}
        isPending={false}
        error={null}
        onRetry={() => undefined}
        empty={null}
      />,
    )

    expect(screen.getByRole('cell', { name: '081200000001' })).toHaveAttribute('data-label', 'Telp')
    expect(screen.getByRole('cell', { name: 'Rp 5.000' })).toHaveAttribute('data-label', 'Total Belanja')
    expect(screen.getByRole('cell', { name: 'aksi' })).not.toHaveAttribute('data-label')
  })
})
