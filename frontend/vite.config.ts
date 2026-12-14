import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwind from '@tailwindcss/vite'

const proxy = {
  '/api': 'http://127.0.0.1:8000',
  '/sanctum': 'http://127.0.0.1:8000',
}

export default defineConfig({
  plugins: [vue(), tailwind()],
  server: { proxy },
  preview: { proxy },
})
