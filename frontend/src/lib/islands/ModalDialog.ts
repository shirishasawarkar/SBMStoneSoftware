const openerMap = new Map<string, HTMLElement>();

export function openModal(modalId: string): void {
  const backdrop = document.getElementById(modalId);
  if (!backdrop) return;

  if (document.activeElement instanceof HTMLElement) {
    openerMap.set(modalId, document.activeElement);
  }

  backdrop.hidden = false;
  const dialog = backdrop.querySelector<HTMLElement>('.md-modal');
  dialog?.focus();
}

export function closeModal(modalId: string): void {
  const backdrop = document.getElementById(modalId);
  if (!backdrop) return;

  backdrop.hidden = true;
  const opener = openerMap.get(modalId);
  if (opener) {
    opener.focus();
    openerMap.delete(modalId);
  }
}

export function initModalDialogs(): void {
  document.addEventListener('click', (event: MouseEvent) => {
    const target = event.target as HTMLElement | null;
    if (!target) return;

    const openTrigger = target.closest<HTMLElement>('[data-modal-open]');
    if (openTrigger) {
      const id = openTrigger.getAttribute('data-modal-open');
      if (id) openModal(id);
      return;
    }

    const closeTrigger = target.closest<HTMLElement>('[data-modal-close]');
    if (closeTrigger) {
      const id = closeTrigger.getAttribute('data-modal-close');
      if (id) closeModal(id);
      return;
    }

    if (target.classList.contains('md-modal-backdrop') && target.id) {
      closeModal(target.id);
    }
  });

  document.addEventListener('keydown', (event: KeyboardEvent) => {
    if (event.key !== 'Escape') return;
    const openBackdrops = document.querySelectorAll<HTMLElement>('.md-modal-backdrop:not([hidden])');
    openBackdrops.forEach((el) => {
      if (el.id) closeModal(el.id);
    });
  });
}
