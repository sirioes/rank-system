export type SavedDownload = { href: string; filename: string }

export function stubDownloads(): SavedDownload[] {
  const saved: SavedDownload[] = []
  vi.stubGlobal('URL', Object.assign(URL, { createObjectURL: vi.fn(() => 'blob:rekap'), revokeObjectURL: vi.fn() }))
  vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(function (this: HTMLAnchorElement) {
    saved.push({ href: this.href, filename: this.download })
  })

  return saved
}

export function xlsxResponse(filename: string): Response {
  return new Response(new Blob(['PK']), {
    status: 200,
    headers: {
      'Content-Type': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      'Content-Disposition': `attachment; filename="${filename}"; filename*=UTF-8''${filename}`,
    },
  })
}
