import { formatAngka, formatRupiah, formatTanggal } from './format'

describe('formatRupiah', () => {
  it('memakai pemisah ribuan titik', () => {
    expect(formatRupiah(1250000)).toBe('Rp 1.250.000')
  })

  it('menampilkan nol', () => {
    expect(formatRupiah(0)).toBe('Rp 0')
  })

  it('memakai koma desimal tanpa nol berlebih', () => {
    expect(formatRupiah(1250000.5)).toBe('Rp 1.250.000,5')
  })

  it('menampilkan sampai empat desimal', () => {
    expect(formatRupiah(0.1234)).toBe('Rp 0,1234')
  })
})

describe('formatAngka', () => {
  it('memakai pemisah ribuan titik', () => {
    expect(formatAngka(1284)).toBe('1.284')
  })
})

describe('formatTanggal', () => {
  it('mengubah UTC ke WITA', () => {
    expect(formatTanggal('2026-11-03T00:52:00Z')).toBe('3 Nov 2026, 08.52')
  })

  it('berpindah hari saat melewati tengah malam WITA', () => {
    expect(formatTanggal('2026-08-15T16:05:00Z')).toBe('16 Agu 2026, 00.05')
  })
})
