import { defineConfig } from 'astro/config';
import tailwindcss from '@tailwindcss/vite';

const proxyBase = process.env.DEV_API_PROXY_TARGET || 'http://localhost/SBM';

export default defineConfig({
  output: 'static',
  base: '/SBM',
  server: {
    port: 4321,
    host: true,
  },
  vite: {
    plugins: [tailwindcss()],
    server: {
      proxy: {
        '/api': {
          target: proxyBase,
          changeOrigin: true,
        },
        '/uploads': {
          target: proxyBase,
          changeOrigin: true,
        },
      },
    },
  },
});
