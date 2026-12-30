/* Modern Public Player — Admin Customizer Studio Script
 * Live same-origin preview sync, color/hex sync, ARIA tabs, copy helpers, reset modal.
 */
(() => {
  'use strict';

  const root = document.documentElement;
  const switcher = document.getElementById('station-switcher');
  const form = document.getElementById('settings-form');
  const unsavedPill = document.getElementById('unsaved-pill');

  const accentPicker = document.getElementById('field-accent-picker');
  const accentHex = document.getElementById('field-accent-hex');
  const themeSelect = document.getElementById('field-theme');
  const taglineInput = document.getElementById('field-tagline');
  const footerInput = document.getElementById('field-footer');

  const toggleVisualizer = document.getElementById('toggle-visualizer');
  const toggleHistory = document.getElementById('toggle-history');
  const toggleListeners = document.getElementById('toggle-listeners');
  const toggleSleep = document.getElementById('toggle-sleep');

  const logoFileInput = document.getElementById('logo-file-input');
  const logoFileError = document.getElementById('logo-file-error');
  const logoPreviewImg = document.getElementById('logo-preview-img');
  const logoMonogram = document.getElementById('logo-monogram');

  const previewIframe = document.getElementById('live-preview-iframe');
  const previewWrap = document.getElementById('preview-frame-wrap');
  const reloadPreviewBtn = document.getElementById('reload-preview-btn');
  const previewTabs = Array.from(document.querySelectorAll('.preview-tab'));

  const copyFeedback = document.getElementById('admin-copy-feedback');
  const resetBtn = document.getElementById('open-reset-btn');
  const resetDialog = document.getElementById('reset-dialog');

  let previewObjectUrl = null;

  // Station switcher navigation
  if (switcher) {
    switcher.addEventListener('change', () => {
      const base = switcher.dataset.switchBase || '/play-admin/';
      const normalized = base.endsWith('/') ? base : `${base}/`;
      window.location.assign(`${normalized}${encodeURIComponent(switcher.value)}`);
    });
  }

  // Logo image error fallback
  if (logoPreviewImg) {
    logoPreviewImg.addEventListener('error', () => {
      logoPreviewImg.hidden = true;
      if (logoMonogram) {
        logoMonogram.hidden = false;
      }
    });
  }

  // File upload client-side size check & instant local preview
  if (logoFileInput) {
    logoFileInput.addEventListener('change', () => {
      const file = logoFileInput.files && logoFileInput.files[0];
      if (logoFileError) {
        logoFileError.hidden = true;
        logoFileError.textContent = '';
      }
      if (!file) {
        return;
      }
      const maxBytes = 2 * 1024 * 1024;
      if (file.size > maxBytes) {
        if (logoFileError) {
          logoFileError.textContent = 'File exceeds 2 MB limit. Please choose a smaller logo.';
          logoFileError.hidden = false;
        }
        logoFileInput.value = '';
        return;
      }
      if (previewObjectUrl) {
        URL.revokeObjectURL(previewObjectUrl);
      }
      if (logoPreviewImg && /^image\/(png|jpeg|webp|svg\+xml)$/.test(file.type)) {
        previewObjectUrl = URL.createObjectURL(file);
        logoPreviewImg.src = previewObjectUrl;
        logoPreviewImg.hidden = false;
        if (logoMonogram) {
          logoMonogram.hidden = true;
        }
      }
    });
  }

  window.addEventListener('pagehide', () => {
    if (previewObjectUrl) {
      URL.revokeObjectURL(previewObjectUrl);
    }
  });

  // Live same-origin preview sync (no cross-origin postMessage)
  function collectLivePatch() {
    const hex = accentHex ? accentHex.value.trim().toLowerCase() : '';
    return {
      accent_color: /^#[0-9a-f]{6}$/.test(hex) ? hex : undefined,
      theme: themeSelect ? themeSelect.value : undefined,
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
      // Ignore if iframe is still loading or blocked by origin
    }
  }

  function markDirty() {
    if (unsavedPill) {
      unsavedPill.hidden = false;
    }
  }

  // Accent color picker <-> hex input sync
  if (accentPicker && accentHex) {
    accentPicker.addEventListener('input', () => {
      accentHex.value = accentPicker.value.toLowerCase();
      markDirty();
      pushLivePreview();
    });
    accentHex.addEventListener('input', () => {
      const val = accentHex.value.trim();
      if (/^#[0-9a-fA-F]{6}$/.test(val)) {
        accentPicker.value = val.toLowerCase();
        pushLivePreview();
      }
      markDirty();
    });
  }

  // Bind live preview listeners to form controls
  if (form) {
    form.addEventListener('input', (event) => {
      if (event.target !== accentHex && event.target !== accentPicker) {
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

  // ARIA Preview Mode Tabs
  function activateTab(tab, focusIt = false) {
    const mode = tab.dataset.previewMode === 'embed' ? 'embed' : 'full';
    const src = tab.dataset.previewSrc || '';

    for (const t of previewTabs) {
      const active = t === tab;
      t.classList.toggle('is-active', active);
      t.setAttribute('aria-selected', String(active));
      t.tabIndex = active ? 0 : -1;
    }

    if (previewWrap) {
      previewWrap.classList.toggle('is-embed', mode === 'embed');
      previewWrap.classList.toggle('is-full', mode === 'full');
      previewWrap.setAttribute('aria-labelledby', tab.id);
    }

    if (previewIframe && src && previewIframe.getAttribute('src') !== src) {
      previewIframe.setAttribute('src', src);
    }

    if (focusIt) {
      tab.focus();
    }
  }

  previewTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activateTab(tab));
    tab.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        const dir = e.key === 'ArrowRight' ? 1 : -1;
        const nextIdx = (index + dir + previewTabs.length) % previewTabs.length;
        activateTab(previewTabs[nextIdx], true);
      } else if (e.key === 'Home') {
        e.preventDefault();
        activateTab(previewTabs[0], true);
      } else if (e.key === 'End') {
        e.preventDefault();
        activateTab(previewTabs[previewTabs.length - 1], true);
      }
    });
  });

  // Copy buttons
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
        copyFeedback.textContent = 'Copied to clipboard!';
        window.setTimeout(() => {
          if (copyFeedback.textContent === 'Copied to clipboard!') {
            copyFeedback.textContent = '';
          }
        }, 2200);
      }
    });
  });

  // Native Reset confirmation dialog (with Safari closedby fallback)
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
    resetBtn.addEventListener('click', () => {
      resetDialog.showModal();
    });
  }
})();
