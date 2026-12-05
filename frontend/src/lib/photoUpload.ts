export interface PhotoUploadController {
  getState: () => { file: File | null; removePhoto: boolean };
  setExistingPhoto: (url: string | null | undefined) => void;
  reset: () => void;
}

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_BYTES = 2 * 1024 * 1024;

export function initOptionalPhotoUpload(rootId: string): PhotoUploadController {
  const root = document.getElementById(rootId);
  if (!root) {
    return {
      getState: () => ({ file: null, removePhoto: false }),
      setExistingPhoto: () => {},
      reset: () => {},
    };
  }

  const dropzone = root.querySelector('[data-dropzone]') as HTMLElement;
  const input = root.querySelector('[data-file-input]') as HTMLInputElement;
  const emptyState = root.querySelector('[data-empty-state]') as HTMLElement;
  const previewState = root.querySelector('[data-preview-state]') as HTMLElement;
  const previewImg = root.querySelector('[data-preview-img]') as HTMLImageElement;
  const btnChange = root.querySelector('[data-btn-change]') as HTMLButtonElement;
  const btnRemove = root.querySelector('[data-btn-remove]') as HTMLButtonElement;
  const errorEl = root.querySelector('[data-photo-error]') as HTMLElement;

  let selectedFile: File | null = null;
  let removePhoto = false;
  let objectUrl: string | null = null;

  function showError(msg: string) {
    errorEl.textContent = msg;
    errorEl.classList.remove('hidden');
  }

  function clearError() {
    errorEl.textContent = '';
    errorEl.classList.add('hidden');
  }

  function showPreview(src: string) {
    previewImg.src = src;
    emptyState.classList.add('hidden');
    previewState.classList.remove('hidden');
    previewState.classList.add('flex');
  }

  function showEmpty() {
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }
    previewImg.src = '';
    previewState.classList.add('hidden');
    previewState.classList.remove('flex');
    emptyState.classList.remove('hidden');
  }

  function handleFile(file: File | null | undefined) {
    clearError();
    if (!file) return;
    if (!ALLOWED_TYPES.includes(file.type)) {
      showError('Please select a JPG, PNG, or WebP image.');
      return;
    }
    if (file.size > MAX_BYTES) {
      showError('Image size must be under 2 MB.');
      return;
    }
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = URL.createObjectURL(file);
    selectedFile = file;
    removePhoto = false;
    showPreview(objectUrl);
  }

  dropzone.addEventListener('click', (e) => {
    const target = e.target as HTMLElement;
    if (target.closest('[data-btn-remove]')) return;
    input.click();
  });

  dropzone.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      input.click();
    }
  });

  dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropzone.classList.add('border-[#0066CC]', 'bg-blue-50/40');
  });

  dropzone.addEventListener('dragleave', () => {
    dropzone.classList.remove('border-[#0066CC]', 'bg-blue-50/40');
  });

  dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('border-[#0066CC]', 'bg-blue-50/40');
    handleFile(e.dataTransfer?.files?.[0]);
  });

  input.addEventListener('change', () => {
    handleFile(input.files?.[0]);
  });

  btnChange?.addEventListener('click', (e) => {
    e.stopPropagation();
    input.click();
  });

  btnRemove?.addEventListener('click', (e) => {
    e.stopPropagation();
    selectedFile = null;
    removePhoto = true;
    input.value = '';
    clearError();
    showEmpty();
  });

  return {
    getState: () => ({ file: selectedFile, removePhoto }),
    setExistingPhoto: (url) => {
      selectedFile = null;
      removePhoto = false;
      clearError();
      if (url && url.trim() !== '') {
        showPreview(url);
      } else {
        showEmpty();
      }
    },
    reset: () => {
      selectedFile = null;
      removePhoto = false;
      input.value = '';
      clearError();
      showEmpty();
    },
  };
}

export function getInitials(name: string): string {
  const parts = String(name || '')
    .trim()
    .split(/\s+/)
    .filter(Boolean);
  if (parts.length === 0) return 'S';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[1][0]).toUpperCase();
}

export function renderAvatarHtml(photoPath: string | null | undefined, name: string, sizeClass = 'h-10 w-10 text-xs'): string {
  if (photoPath && photoPath.trim() !== '') {
    return `<img src="${photoPath}" alt="${name}" class="${sizeClass} shrink-0 rounded-full border border-slate-200 object-cover" />`;
  }
  return `<div class="${sizeClass} flex shrink-0 items-center justify-center rounded-full bg-[#004799]/10 font-bold text-[#004799] ring-1 ring-[#004799]/15">${getInitials(name)}</div>`;
}

export function renderVehicleThumbHtml(photoPath: string | null | undefined, regNo: string): string {
  if (photoPath && photoPath.trim() !== '') {
    return `<img src="${photoPath}" alt="${regNo}" class="h-12 w-20 shrink-0 rounded-lg border border-slate-200 object-cover" />`;
  }
  return `<div class="flex h-12 w-20 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-100 text-slate-500">
    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
      <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
    </svg>
  </div>`;
}
