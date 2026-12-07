import { defineConfig } from 'astro/config';
import tailwindcss from '@tailwindcss/vite';

const proxyOrigin = process.env.DEV_API_PROXY_TARGET || 'http://localhost';
const legacyProxyTarget = `${proxyOrigin.replace(/\/$/, '')}/SBM`;

const devRootRedirectPlugin = () => ({
  name: 'sbm-dev-root-redirect',
  configureServer(server) {
    const handler = (req, res, next) => {
      const orig = req.originalUrl || req.url;
      if (orig === '/' || orig === '') {
        res.statusCode = 302;
        res.setHeader('Location', '/SBM/');
        res.end();
        return;
      }
      if (orig === '/favicon.ico') {
        res.statusCode = 302;
        res.setHeader('Location', '/SBM/favicon.svg');
        res.end();
        return;
      }
      next();
    };
    if (Array.isArray(server.middlewares.stack)) {
      server.middlewares.stack.unshift({ route: '', handle: handler });
    } else {
      server.middlewares.use(handler);
    }
  },
});

export default defineConfig({
  output: 'static',
  base: process.env.ASTRO_BASE || '/SBM',
  server: {
    port: 4321,
    host: true,
  },
  vite: {
    plugins: [tailwindcss(), devRootRedirectPlugin()],
    server: {
      proxy: {
        '/SBM/api': {
          target: proxyOrigin,
          changeOrigin: true,
        },
        '/SBM/uploads': {
          target: proxyOrigin,
          changeOrigin: true,
        },
        '/api': {
          target: legacyProxyTarget,
          changeOrigin: true,
        },
        '/uploads': {
          target: legacyProxyTarget,
          changeOrigin: true,
        },
      },
    },
  },
});
