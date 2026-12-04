type Route = { status: number; body: unknown }

export function mockFetch(routes: Record<string, Route>) {
  const fetchMock = vi.fn((input: RequestInfo | URL) => {
    const url = input instanceof Request ? input.url : input.toString()
    const route = routes[url]
    if (route === undefined) {
      return Promise.reject(new Error(`Rute tidak di-mock: ${url}`))
    }

    return Promise.resolve(
      new Response(JSON.stringify(route.body), {
        status: route.status,
        headers: { 'Content-Type': 'application/json' },
      }),
    )
  })
  vi.stubGlobal('fetch', fetchMock)

  return fetchMock
}
