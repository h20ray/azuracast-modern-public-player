/* Modern Public Player — v2.0.0 Admin Customizer Studio Script
 * Swatch presets, segmented theme control, drag-drop logo preview, Desktop/Mobile/Embed tabs.
 */
(() => {
  'use strict';

  const root = document.documentElement;
  const switcher = document.getElementById('station-switcher');
  const form = document.getElementById('settings-form');
  const unsavedPill = document.getElementById('unsaved-pill');

  const swatches = Array.from(document.querySelectorAll('.accent-swatch'));
  const accentPicker = document.getElementById('field-accent-picker');
  const accentHex = document.getElementById('field-accent-hex');
  const taglineInput = document.getElementById('field-tagline');
  const footerInput = document.getElementById('field-footer');

  const toggleVisualizer = document.getElementById('toggle-visualizer');
  const toggleHistory = document.getElementById('toggle-history');
  const toggleListeners = document.getElementById('toggle-listeners');
  const toggleSleep = document.getElementById('toggle-sleep');

  const logoDropzone = document.getElementById('logo-dropzone');
  const logoUploadForm = document.getElementById('logo-upload-form');
  const logoUploadSubmit = document.getElementById('logo-upload-submit');
  const logoFileInput = document.getElementById('logo-file-input');
  const logoFileName = document.getElementById('logo-file-name');
  const logoFileError = document.getElementById('logo-file-error');
  const logoPreviewImg = document.getElementById('logo-preview-img');
  const logoMonogram = document.getElementById('logo-monogram');

  const previewIframe = document.getElementById('live-preview-iframe');
  const previewShell = document.getElementById('preview-frame-shell');
  const reloadPreviewBtn = document.getElementById('reload-preview-btn');
  const deviceTabs = Array.from(document.querySelectorAll('.device-tab'));

  const copyFeedback = document.getElementById('admin-copy-feedback');
  const resetBtn = document.getElementById('open-reset-btn');
  const resetDialog = document.getElementById('reset-dialog');

  let previewObjectUrl = null;
  let isUploadingLogo = false;
  let pwaPreviewObjectUrl = null;

  // Station switcher
  if (switcher) {
    switcher.addEventListener('change', () => {
      const base = switcher.dataset.switchBase || '/play-admin/';
      const normalized = base.endsWith('/') ? base : `${base}/`;
      window.location.assign(`${normalized}${encodeURIComponent(switcher.value)}`);
    });
  }

  // Logo fallback + drag/drop + local preview
  if (logoPreviewImg) {
    logoPreviewImg.addEventListener('error', () => {
      logoPreviewImg.hidden = true;
      if (logoMonogram) {
        logoMonogram.hidden = false;
      }
    });
  }

  function handleLogoFile(file, autoSubmit = false) {
    if (logoFileError) {
      logoFileError.hidden = true;
      logoFileError.textContent = '';
    }
    if (!file) {
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      if (logoFileError) {
        logoFileError.textContent = 'File exceeds 2 MB limit.';
        logoFileError.hidden = false;
      }
      if (logoFileName) {
        logoFileName.textContent = 'Drop or browse — saves automatically';
      }
      if (logoFileInput) {
        logoFileInput.value = '';
      }
      return;
    }
    if (!/^image\/(png|jpeg|webp|svg\+xml)$/.test(file.type) && !/\.(png|jpe?g|webp|svg)$/i.test(file.name)) {
      if (logoFileError) {
        logoFileError.textContent = 'Please choose a PNG, JPG, WebP, or SVG image.';
        logoFileError.hidden = false;
      }
      if (logoFileInput) {
        logoFileInput.value = '';
      }
      return;
    }
    if (previewObjectUrl) {
      URL.revokeObjectURL(previewObjectUrl);
    }
    if (logoPreviewImg) {
      previewObjectUrl = URL.createObjectURL(file);
      logoPreviewImg.src = previewObjectUrl;
      logoPreviewImg.hidden = false;
      if (logoMonogram) {
        logoMonogram.hidden = true;
      }
    }
    if (autoSubmit && logoUploadForm && !isUploadingLogo) {
      isUploadingLogo = true;
      if (logoFileName) {
        logoFileName.textContent = `Uploading ${file.name}…`;
      }
      if (logoUploadSubmit) {
        logoUploadSubmit.disabled = true;
        logoUploadSubmit.textContent = 'Uploading…';
      }
      window.setTimeout(() => logoUploadForm.submit(), 80);
    } else if (logoFileName) {
      logoFileName.textContent = file.name;
    }
  }

  if (logoUploadForm) {
    logoUploadForm.addEventListener('submit', (e) => {
      const file = logoFileInput && logoFileInput.files && logoFileInput.files[0];
      if (!file) {
        e.preventDefault();
        if (logoFileError) {
          logoFileError.textContent = 'Please choose an image file first.';
          logoFileError.hidden = false;
        }
        return;
      }
      if (isUploadingLogo) {
        e.preventDefault();
        return;
      }
      isUploadingLogo = true;
      if (logoFileName) {
        logoFileName.textContent = `Uploading ${file.name}…`;
      }
      if (logoUploadSubmit) {
        logoUploadSubmit.disabled = true;
        logoUploadSubmit.textContent = 'Uploading…';
      }
    });
  }

  if (logoFileInput) {
    logoFileInput.addEventListener('change', () => {
      handleLogoFile(logoFileInput.files && logoFileInput.files[0], true);
    });
  }

  if (logoDropzone && logoFileInput) {
    ['dragenter', 'dragover'].forEach((evt) => {
      logoDropzone.addEventListener(evt, (e) => {
        e.preventDefault();
        logoDropzone.classList.add('is-dragover');
      });
    });
    ['dragleave', 'drop'].forEach((evt) => {
      logoDropzone.addEventListener(evt, (e) => {
        e.preventDefault();
        logoDropzone.classList.remove('is-dragover');
      });
    });
    logoDropzone.addEventListener('drop', (e) => {
      const files = e.dataTransfer && e.dataTransfer.files;
      if (files && files.length > 0) {
        logoFileInput.files = files;
        handleLogoFile(files[0], true);
      }
    });
  }

  // Reusable auto-upload wiring for App Icon (PWA) dropzone + color-pair sync
  const pwaDropzone = document.getElementById('pwa-icon-dropzone');
  const pwaUploadForm = document.getElementById('pwa-icon-upload-form');
  const pwaUploadSubmit = document.getElementById('pwa-icon-upload-submit');
  const pwaFileInput = document.getElementById('pwa-icon-input');
  const pwaFileName = document.getElementById('pwa-icon-file-name');
  const pwaFileError = document.getElementById('pwa-icon-error');
  const pwaPreviewImg = document.getElementById('pwa-icon-preview-img');
  const pwaMonogram = document.getElementById('pwa-icon-monogram');
  let isUploadingPwaIcon = false;

  if (pwaPreviewImg) {
    pwaPreviewImg.addEventListener('error', () => {
      pwaPreviewImg.hidden = true;
      if (pwaMonogram) pwaMonogram.hidden = false;
    });
  }

  function handlePwaIconFile(file, autoSubmit = false) {
    if (pwaFileError) {
      pwaFileError.hidden = true;
      pwaFileError.textContent = '';
    }
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
      if (pwaFileError) {
        pwaFileError.textContent = 'File exceeds 2 MB limit.';
        pwaFileError.hidden = false;
      }
      if (pwaFileName) pwaFileName.textContent = 'Drop or browse — auto-resizes to 192 & 512px';
      if (pwaFileInput) pwaFileInput.value = '';
      return;
    }
    if (!/^image\/(png|jpeg|webp|svg\+xml)$/.test(file.type) && !/\.(png|jpe?g|webp|svg)$/i.test(file.name)) {
      if (pwaFileError) {
        pwaFileError.textContent = 'Please choose a PNG, JPG, WebP, or SVG image.';
        pwaFileError.hidden = false;
      }
      if (pwaFileInput) pwaFileInput.value = '';
      return;
    }
    if (pwaPreviewImg) {
      if (pwaPreviewObjectUrl) URL.revokeObjectURL(pwaPreviewObjectUrl);
      pwaPreviewObjectUrl = URL.createObjectURL(file);
      pwaPreviewImg.src = pwaPreviewObjectUrl;
      pwaPreviewImg.hidden = false;
      if (pwaMonogram) pwaMonogram.hidden = true;
    }
    if (autoSubmit && pwaUploadForm && !isUploadingPwaIcon) {
      isUploadingPwaIcon = true;
      if (pwaFileName) pwaFileName.textContent = `Uploading ${file.name}…`;
      if (pwaUploadSubmit) {
        pwaUploadSubmit.disabled = true;
        pwaUploadSubmit.textContent = 'Uploading…';
      }
      window.setTimeout(() => pwaUploadForm.submit(), 80);
    } else if (pwaFileName) {
      pwaFileName.textContent = file.name;
    }
  }

  if (pwaUploadForm) {
    pwaUploadForm.addEventListener('submit', (e) => {
      const file = pwaFileInput && pwaFileInput.files && pwaFileInput.files[0];
      if (!file) {
        e.preventDefault();
        if (pwaFileError) {
          pwaFileError.textContent = 'Please choose an icon image first.';
          pwaFileError.hidden = false;
        }
        return;
      }
      if (isUploadingPwaIcon) {
        e.preventDefault();
        return;
      }
      isUploadingPwaIcon = true;
      if (pwaFileName) pwaFileName.textContent = `Uploading ${file.name}…`;
      if (pwaUploadSubmit) {
        pwaUploadSubmit.disabled = true;
        pwaUploadSubmit.textContent = 'Uploading…';
      }
    });
  }

  if (pwaFileInput) {
    pwaFileInput.addEventListener('change', () => {
      handlePwaIconFile(pwaFileInput.files && pwaFileInput.files[0], true);
    });
  }

  if (pwaDropzone && pwaFileInput) {
    ['dragenter', 'dragover'].forEach((evt) => {
      pwaDropzone.addEventListener(evt, (e) => {
        e.preventDefault();
        pwaDropzone.classList.add('is-dragover');
      });
    });
    ['dragleave', 'drop'].forEach((evt) => {
      pwaDropzone.addEventListener(evt, (e) => {
        e.preventDefault();
        pwaDropzone.classList.remove('is-dragover');
      });
    });
    pwaDropzone.addEventListener('drop', (e) => {
      const files = e.dataTransfer && e.dataTransfer.files;
      if (files && files.length > 0) {
        pwaFileInput.files = files;
        handlePwaIconFile(files[0], true);
      }
    });
  }

  // Sync PWA Theme & Splash color pickers with hex text fields
  [
    ['field-pwa-theme-picker', 'field-pwa-theme-hex'],
    ['field-pwa-bg-picker', 'field-pwa-bg-hex'],
  ].forEach(([pickerId, hexId]) => {
    const picker = document.getElementById(pickerId);
    const hex = document.getElementById(hexId);
    if (!picker || !hex) return;
    picker.addEventListener('input', () => {
      hex.value = picker.value.toLowerCase();
      markDirty();
    });
    hex.addEventListener('input', () => {
      const val = hex.value.trim();
      if (/^#[0-9a-fA-F]{6}$/.test(val)) {
        picker.value = val.toLowerCase();
      }
      markDirty();
    });
  });

  window.addEventListener('pagehide', () => {
    if (previewObjectUrl) {
      URL.revokeObjectURL(previewObjectUrl);
    }
    if (pwaPreviewObjectUrl) {
      URL.revokeObjectURL(pwaPreviewObjectUrl);
    }
  });

  // Live same-origin preview sync
  function getSelectedTheme() {
    const checked = document.querySelector('input[name="theme"]:checked');
    return checked ? checked.value : 'dark';
  }

  function syncSwatchState(hex) {
    const normalized = hex.toLowerCase();
    for (const btn of swatches) {
      const match = (btn.dataset.swatchHex || '').toLowerCase() === normalized;
      btn.classList.toggle('is-selected', match);
      btn.setAttribute('aria-pressed', String(match));
    }
  }

  function collectLivePatch() {
    const hex = accentHex ? accentHex.value.trim().toLowerCase() : '';
    return {
      accent_color: /^#[0-9a-f]{6}$/.test(hex) ? hex : undefined,
      theme: getSelectedTheme(),
      tagline: taglineInput ? taglineInput.value : undefined,
      custom_footer: footerInput ? footerInput.value : undefined,
      show_visualizer: toggleVisualizer ? toggleVisualizer.checked : undefined,
      show_history: toggleHistory ? toggleHistory.checked : undefined,
      show_listeners: toggleListeners ? toggleListeners.checked : undefined,
      show_sleep_timer: toggleSleep ? toggleSleep.checked : undefined,
    };
  }

  function pushLivePreview() {
    const patch = collectLivePatch();
    if (patch.accent_color) {
      root.style.setProperty('--accent', patch.accent_color);
      syncSwatchState(patch.accent_color);
    }
    if (!previewIframe) {
      return;
    }
    try {
      const win = previewIframe.contentWindow;
      if (win && typeof win.__mppApplyPreview === 'function') {
        win.__mppApplyPreview(patch);
      }
    } catch {
      // Ignore while loading
    }
  }

  function markDirty() {
    if (unsavedPill) {
      unsavedPill.hidden = false;
    }
  }

  function applyAccentColor(hex) {
    const normalized = hex.toLowerCase();
    if (accentPicker) {
      accentPicker.value = normalized;
    }
    if (accentHex) {
      accentHex.value = normalized;
    }
    syncSwatchState(normalized);
    markDirty();
    pushLivePreview();
  }

  swatches.forEach((btn) => {
    btn.addEventListener('click', () => {
      const hex = btn.dataset.swatchHex || '';
      if (/^#[0-9a-fA-F]{6}$/.test(hex)) {
        applyAccentColor(hex);
      }
    });
  });

  if (accentPicker && accentHex) {
    accentPicker.addEventListener('input', () => {
      accentHex.value = accentPicker.value.toLowerCase();
      syncSwatchState(accentHex.value);
      markDirty();
      pushLivePreview();
    });
    accentHex.addEventListener('input', () => {
      const val = accentHex.value.trim();
      if (/^#[0-9a-fA-F]{6}$/.test(val)) {
        accentPicker.value = val.toLowerCase();
        syncSwatchState(val);
        pushLivePreview();
      }
      markDirty();
    });
  }

  if (form) {
    form.addEventListener('input', (e) => {
      if (e.target !== accentHex && e.target !== accentPicker) {
        markDirty();
        pushLivePreview();
      }
    });
    form.addEventListener('change', () => {
      markDirty();
      pushLivePreview();
    });
  }

  if (previewIframe) {
    previewIframe.addEventListener('load', () => {
      pushLivePreview();
    });
  }

  if (reloadPreviewBtn && previewIframe) {
    reloadPreviewBtn.addEventListener('click', () => {
      try {
        previewIframe.contentWindow.location.reload();
      } catch {
        previewIframe.src = previewIframe.src;
      }
    });
  }

  // Desktop / Mobile / Embed ARIA Device Tabs
  function activateTab(tab, focusIt = false) {
    const mode = tab.dataset.previewMode || 'desktop';
    const src = tab.dataset.previewSrc || '';

    for (const t of deviceTabs) {
      const active = t === tab;
      t.classList.toggle('is-active', active);
      t.setAttribute('aria-selected', String(active));
      t.tabIndex = active ? 0 : -1;
    }

    if (previewShell) {
      previewShell.classList.remove('is-desktop', 'is-mobile', 'is-embed');
      previewShell.classList.add(`is-${mode}`);
      previewShell.setAttribute('aria-labelledby', tab.id);
    }

    if (previewIframe && src && previewIframe.getAttribute('src') !== src) {
      previewIframe.setAttribute('src', src);
    }

    if (focusIt) {
      tab.focus();
    }
  }

  deviceTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activateTab(tab));
    tab.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        const dir = e.key === 'ArrowRight' ? 1 : -1;
        const nextIdx = (index + dir + deviceTabs.length) % deviceTabs.length;
        activateTab(deviceTabs[nextIdx], true);
      } else if (e.key === 'Home') {
        e.preventDefault();
        activateTab(deviceTabs[0], true);
      } else if (e.key === 'End') {
        e.preventDefault();
        activateTab(deviceTabs[deviceTabs.length - 1], true);
      }
    });
  });

  // Copy helpers
  document.querySelectorAll('.copy-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const target = document.getElementById(btn.dataset.copyTarget);
      if (!target) {
        return;
      }
      const text = target.value || target.textContent || '';
      try {
        await navigator.clipboard.writeText(text);
      } catch {
        target.select();
        document.execCommand('copy');
      }
      if (copyFeedback) {
        copyFeedback.hidden = false;
        copyFeedback.textContent = 'Copied to clipboard';
        window.setTimeout(() => {
          if (copyFeedback.textContent === 'Copied to clipboard') {
            copyFeedback.textContent = '';
            copyFeedback.hidden = true;
          }
        }, 2000);
      }
    });
  });

  // Reset confirmation dialog
  if (resetBtn && resetDialog) {
    resetDialog.addEventListener('close', () => {
      resetDialog.returnValue = '';
    });
    if (!('closedBy' in HTMLDialogElement.prototype) && resetDialog.getAttribute('closedby') === 'any') {
      const outside = (e) => {
        const r = resetDialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      let pressedOutside = false;
      resetDialog.addEventListener('pointerdown', (e) => {
        pressedOutside = outside(e);
      });
      resetDialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && outside(e)) {
          resetDialog.close();
        }
      });
    }
    resetBtn.addEventListener('click', () => resetDialog.showModal());
  }
})();
