import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

const DEV_HOST = '127.0.0.1'
const DEV_PORT = 5173
const DEV_ORIGIN = `http://${DEV_HOST}:${String(DEV_PORT)}`
const BACKEND_ORIGIN = 'http://127.0.0.1:8000'

export default defineConfig({
  base: '/app/',
  plugins: [react(), tailwindcss()],
  build: {
    outDir: '../backend/public/app',
    emptyOutDir: true,
    assetsInlineLimit: 0,
  },
  server: {
    host: DEV_HOST,
    port: DEV_PORT,
    strictPort: true,
    proxy: {
      '/api': {
        target: BACKEND_ORIGIN,
        changeOrigin: true,
        configure: (proxy) => {
          proxy.on('proxyReq', (proxyRequest, request) => {
            if (request.headers.origin === DEV_ORIGIN) {
              proxyRequest.setHeader('Origin', BACKEND_ORIGIN)
            }
          })
        },
      },
    },
  },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: ['./src/test/setup.ts'],
  },
})
