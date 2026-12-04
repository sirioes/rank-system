import type { components } from './schema'

type Schemas = components['schemas']

export type DashboardSummary = Schemas['DashboardResource']
export type CabangList = Schemas['CabangListResource']
export type RingkasanCabang = Schemas['CabangResource']
export type DetailCabang = Schemas['DetailCabangResource']
export type Ranking = Schemas['RankingResource']
export type PeringkatGuide = Schemas['PeringkatResource']
export type CatatanList = Schemas['CatatanResource']
export type CatatanBaris = Schemas['CatatanBarisResource']
export type HasilBersihkan = Schemas['HasilBersihkanResource']
