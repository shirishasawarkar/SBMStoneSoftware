export const BASE_URL: string = import.meta.env.BASE_URL || '/';

export const BASE_PREFIX: string =
  BASE_URL === '/' ? '' : `/${BASE_URL.replace(/^\/+|\/+$/g, '')}`;

/**
 * Prefixes an app-internal path with Astro's configured base (e.g. '/SBM').
 */
export function withBase(path: string): string {
  if (!path) return BASE_PREFIX || '/';
  if (
    path.startsWith('http://') ||
    path.startsWith('https://') ||
    path.startsWith('mailto:') ||
    path.startsWith('tel:') ||
    path.startsWith('#')
  ) {
    return path;
  }
  const clean = path.startsWith('/') ? path : `/${path}`;
  if (BASE_PREFIX && (clean === BASE_PREFIX || clean.startsWith(`${BASE_PREFIX}/`))) {
    return clean;
  }
  return `${BASE_PREFIX}${clean}` || '/';
}

/**
 * Strips Astro's base prefix from a URL pathname for route matching.
 */
export function stripBase(pathname: string): string {
  const clean = pathname || '/';
  let withoutBase = clean;
  if (BASE_PREFIX && (clean === BASE_PREFIX || clean.startsWith(`${BASE_PREFIX}/`))) {
    withoutBase = clean.slice(BASE_PREFIX.length) || '/';
  }
  if (withoutBase === '/') return '/';
  return withoutBase.replace(/\/+$/, '') || '/';
}
