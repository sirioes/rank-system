type Route = { status: number; body: unknown }

const NO_CONTENT = 204

export function requestUrl(input: RequestInfo | URL): string {
  if (typeof input === 'string') {
    return input
  }

  return input instanceof URL ? input.href : input.url
}

export function mockFetch(routes: Record<string, Route>) {
  const fetchMock = vi.fn<typeof fetch>((input, init) => {
    const url = requestUrl(input)
    const method = init?.method ?? 'GET'
    const key = method === 'GET' ? url : `${method} ${url}`
    const route = routes[key]
    if (route === undefined) {
      return Promise.reject(new Error(`Rute tidak di-mock: ${key}`))
    }

    return Promise.resolve(
      new Response(route.status === NO_CONTENT ? null : JSON.stringify(route.body), {
        status: route.status,
        headers: { 'Content-Type': 'application/json' },
      }),
    )
  })
  vi.stubGlobal('fetch', fetchMock)

  return fetchMock
}
