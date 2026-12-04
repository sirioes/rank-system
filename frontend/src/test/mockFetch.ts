type Route = { status: number; body: unknown }

export function mockFetch(routes: Record<string, Route>) {
  const fetchMock = vi.fn<typeof fetch>((input, init) => {
    const url = input instanceof Request ? input.url : input.toString()
    const method = init?.method ?? 'GET'
    const key = method === 'GET' ? url : `${method} ${url}`
    const route = routes[key]
    if (route === undefined) {
      return Promise.reject(new Error(`Rute tidak di-mock: ${key}`))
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
