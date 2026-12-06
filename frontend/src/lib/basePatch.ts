import { BASE_PREFIX, withBase } from './url';

declare global {
  interface Window {
    __SBM_BASE_PATCHED__?: boolean;
  }
}

/**
 * Ensures internal links (<a href="/...">) and direct fetch('/api/...') calls
 * automatically respect Astro's base path (e.g. '/SBM') in both dev and XAMPP builds.
 */
export function installBasePathRuntime(): void {
  if (typeof window === 'undefined' || window.__SBM_BASE_PATCHED__) return;
  window.__SBM_BASE_PATCHED__ = true;

  if (BASE_PREFIX) {
    const origFetch = window.fetch.bind(window);
    window.fetch = (input: RequestInfo | URL, init?: RequestInit): Promise<Response> => {
      if (typeof input === 'string' && input.startsWith('/api/')) {
        return origFetch(`${BASE_PREFIX}${input}`, init);
      }
      if (input instanceof Request) {
        const reqUrl = new URL(input.url, window.location.origin);
        if (reqUrl.origin === window.location.origin && reqUrl.pathname.startsWith('/api/')) {
          const rewritten = `${BASE_PREFIX}${reqUrl.pathname}${reqUrl.search}`;
          return origFetch(new Request(rewritten, input), init);
        }
      }
      return origFetch(input, init);
    };

    const rewriteAnchor = (a: HTMLAnchorElement): void => {
      const href = a.getAttribute('href');
      if (!href || !href.startsWith('/')) return;
      if (href.startsWith('//') || href === BASE_PREFIX || href.startsWith(`${BASE_PREFIX}/`)) return;
      a.setAttribute('href', withBase(href));
    };

    const rewriteAllAnchors = (): void => {
      document.querySelectorAll<HTMLAnchorElement>('a[href^="/"]').forEach(rewriteAnchor);
    };

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', rewriteAllAnchors, { once: true });
    } else {
      rewriteAllAnchors();
    }

    document.addEventListener(
      'click',
      (e) => {
        const target = e.target as HTMLElement | null;
        const anchor = target?.closest?.('a[href^="/"]') as HTMLAnchorElement | null;
        if (anchor) rewriteAnchor(anchor);
      },
      true
    );
  }
}
