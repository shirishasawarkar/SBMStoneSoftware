export function initDrawerToggle(): void {
  const drawer = document.getElementById('app-nav-drawer');
  const backdrop = document.getElementById('app-drawer-backdrop');
  const openBtn = document.getElementById('nav-menu-btn');
  const closeBtn = document.getElementById('nav-drawer-close');

  if (!drawer || !openBtn) {
    return;
  }

  let lastTrigger: HTMLElement | null = null;

  const setOpen = (open: boolean): void => {
    drawer.setAttribute('data-open', open ? 'true' : 'false');
    openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (backdrop) {
      backdrop.hidden = !open;
    }

    if (open) {
      lastTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : openBtn;
      closeBtn?.focus();
    } else if (lastTrigger) {
      lastTrigger.focus();
      lastTrigger = null;
    }
  };

  openBtn.addEventListener('click', () => {
    const isOpen = drawer.getAttribute('data-open') === 'true';
    setOpen(!isOpen);
  });

  closeBtn?.addEventListener('click', () => setOpen(false));
  backdrop?.addEventListener('click', () => setOpen(false));

  document.addEventListener('keydown', (event: KeyboardEvent) => {
    if (event.key === 'Escape' && drawer.getAttribute('data-open') === 'true') {
      setOpen(false);
    }
  });
}
