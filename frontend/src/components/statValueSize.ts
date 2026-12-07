const VALUE_SIZE_CLASSES: readonly (readonly [maxLength: number, className: string])[] = [
  [7, 'text-[min(2.25rem,calc((100cqi_-_2.5rem)/4.34))]'],
  [9, 'text-[min(2.25rem,calc((100cqi_-_2.5rem)/5.58))]'],
  [11, 'text-[min(2.25rem,calc((100cqi_-_2.5rem)/6.82))]'],
  [13, 'text-[min(2.25rem,calc((100cqi_-_2.5rem)/8.06))]'],
  [15, 'text-[min(2.25rem,calc((100cqi_-_2.5rem)/9.3))]'],
  [17, 'text-[min(2.25rem,calc((100cqi_-_2.5rem)/10.54))]'],
]

const LONGEST_VALUE_CLASS = 'text-[min(2.25rem,calc((100cqi_-_2.5rem)/13.02))]'

export function statValueSizeClass(values: readonly string[]): string {
  const longest = Math.max(0, ...values.map((value) => value.length))

  return VALUE_SIZE_CLASSES.find(([maxLength]) => longest <= maxLength)?.[1] ?? LONGEST_VALUE_CLASS
}
