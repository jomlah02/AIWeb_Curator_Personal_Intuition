import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

const teruskanApi = {
  '/api': {
    target: 'http://127.0.0.1:8000',
    changeOrigin: true,
  },
}

export default defineConfig({
  plugins: [react()],
  resolve: {
    dedupe: ['react', 'react-dom'],
  },
  server: {
    proxy: teruskanApi,
  },
  preview: {
    port: 4173,
    proxy: teruskanApi,
    allowedHosts: ['.trycloudflare.com'],
  },
})
