import type { components } from './schema'

type Schemas = components['schemas']

export type DashboardSummary = Schemas['DashboardResource']
export type CabangList = Schemas['CabangListResource']
export type RingkasanCabang = Schemas['CabangResource']
export type DetailCabang = Schemas['DetailCabangResource']
