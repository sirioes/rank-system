import { statValueSizeClass } from './statValueSize'

describe('statValueSizeClass', () => {
  it('memakai ukuran yang sama untuk satu baris kartu, mengikuti nilai terpanjang', () => {
    expect(statValueSizeClass(['3', '57.151', '390.232.375.401', '53.346'])).toBe(
      statValueSizeClass(['390.232.375.401']),
    )
  })

  it('memakai ukuran lebih kecil untuk nilai yang lebih panjang', () => {
    expect(statValueSizeClass(['57.151'])).not.toBe(statValueSizeClass(['390.232.375.401']))
    expect(statValueSizeClass(['3', '57.151'])).toBe(statValueSizeClass(['', '']))
  })
})
