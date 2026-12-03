export type SnackbarTone = 'info' | 'success' | 'error';

export function showSnackbar(
  message: string,
  tone: SnackbarTone = 'info',
  durationMs: number = 4000
): void {
  const host = document.getElementById('md-snackbar-host');
  if (!host) return;

  const toast = document.createElement('div');
  toast.className = `md-snackbar ${tone !== 'info' ? `md-snackbar--${tone}` : ''}`.trim();
  toast.setAttribute('role', 'status');

  const text = document.createElement('span');
  text.textContent = message;

  const dismiss = document.createElement('button');
  dismiss.type = 'button';
  dismiss.className = 'md-snackbar__dismiss';
  dismiss.setAttribute('aria-label', 'Dismiss notification');
  dismiss.textContent = '✕';

  const removeToast = (): void => {
    toast.remove();
  };

  dismiss.addEventListener('click', removeToast);
  toast.append(text, dismiss);
  host.appendChild(toast);

  if (durationMs > 0) {
    window.setTimeout(removeToast, durationMs);
  }
}
