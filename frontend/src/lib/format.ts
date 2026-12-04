const MAX_FRACTION_DIGITS = 4

const angkaFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: MAX_FRACTION_DIGITS })

const tanggalFormatter = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
  hourCycle: 'h23',
  timeZone: 'Asia/Makassar',
})

export function formatAngka(nilai: number): string {
  return angkaFormatter.format(nilai)
}

export function formatRupiah(nilai: number): string {
  return `Rp ${formatAngka(nilai)}`
}

export function formatTanggal(isoUtc: string): string {
  return tanggalFormatter.format(new Date(isoUtc))
}
