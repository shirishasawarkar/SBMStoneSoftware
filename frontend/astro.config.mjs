import { defineConfig } from 'astro/config';

const proxyTarget = process.env.DEV_API_PROXY_TARGET;

export default defineConfig({
  server: {
    port: 4321,
    host: true,
  },
  vite: proxyTarget
    ? {
        server: {
          proxy: {
            '/api': {
              target: proxyTarget,
              changeOrigin: true,
              rewrite: (path) => path.replace(/^\/api/, ''),
            },
          },
        },
      }
    : undefined,
});
