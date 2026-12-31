/* Modern Public Player — v2.3.0 Runtime
 * Vivid 4-Color 60fps Audio-Reactive Gemini Live Horizon Wave (<canvas>, zero vertical bars).
 * Real 3-band Web Audio FFT (bass/mid/treble, snappy attack/silky decay) + full per-station PWA.
 */
(() => {
  'use strict';

  const bootstrapEl = document.getElementById('player-bootstrap');
  if (!bootstrapEl) {
    return;
  }

  let config = {};
  try {
    config = JSON.parse(bootstrapEl.textContent || '{}');
  } catch {
    config = {};
  }

  const station = config.station || {};
  const branding = config.branding || {};
  const isEmbed = Boolean(config.embed || document.documentElement.dataset.mode === 'embed');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const demoPlaying = new URLSearchParams(window.location.search).get('demo_playing') === '1';

  // DOM refs
  const root = document.documentElement;
  const audio = document.getElementById('radio-audio');
  const playBtn = document.getElementById('play-btn');
  const muteBtn = document.getElementById('mute-btn');
  const volumeSlider = document.getElementById('volume-slider');
  const mountSelect = document.getElementById('mount-select');
  const statusPill = document.getElementById('status-pill');
  const statusText = document.getElementById('status-text');
  const listenerPill = document.getElementById('listener-pill');
  const listenerCount = document.getElementById('listener-count');
  const trackArt = document.getElementById('track-art');
  const artPlaceholder = document.getElementById('art-placeholder');
  const trackTitle = document.getElementById('track-title');
  const trackArtist = document.getElementById('track-artist');
  const trackAlbum = document.getElementById('track-album');
  const feedbackEl = document.getElementById('playback-feedback');
  const srAnnouncer = document.getElementById('sr-announcer');
  const stationLogoImg = document.getElementById('station-logo-img');
  const stationMonogram = document.getElementById('station-monogram');
  const stationTagline = document.getElementById('station-tagline');
  const customFooter = document.getElementById('custom-footer');
  const ambientA = document.getElementById('ambient-layer-a');
  const ambientB = document.getElementById('ambient-layer-b');
  const horizonCanvas = document.getElementById('horizon-canvas');
  const historyPanel = document.getElementById('history-panel');
  const historyList = document.getElementById('history-list');
  const historyToggleBtn = document.getElementById('history-toggle-btn');
  const sleepOpenBtn = document.getElementById('sleep-open-btn');
  const sleepDialog = document.getElementById('sleep-dialog');
  const sleepBadge = document.getElementById('sleep-badge');
  const sleepCountdown = document.getElementById('sleep-countdown');
  const sleepDialogStatus = document.getElementById('sleep-dialog-status');
  const sleepCancelBtn = document.getElementById('sleep-cancel-btn');
  const shareOpenBtn = document.getElementById('open-share-btn');
  const shareDialog = document.getElementById('share-dialog');
  const shareCopyFeedback = document.getElementById('share-copy-feedback');
  const installAppBtn = document.getElementById('install-app-btn');
  const iosInstallDialog = document.getElementById('ios-install-dialog');
  const playerGrid = document.getElementById('main-player');

  // State
  let streamUrl = resolveInitialStreamUrl();
  let wantsPlay = false;
  let isMuted = false;
  let userVolume = readStoredVolume();
  let currentArtUrl = '';
  let heroFallbackIndex = 0;
  let activeAmbient = 'a';
  let lastTrackKey = '';
  let pollTimer = null;
  let reconnectTimer = null;
  let reconnectAttempts = 0;
  let retriedWithoutCors = false;
  let deferredInstallPrompt = null;

  // Real 3-band Web Audio FFT + Fluid Wave state
  let audioCtx = null;
  let analyser = null;
  let sourceNode = null;
  let freqData = null;
  let fftMode = 'harmonic'; // 'webaudio' | 'harmonic'
  let waveRaf = 0;
  let waveTime = demoPlaying ? 12.4 : 0;
  let bBass = demoPlaying ? 0.72 : 0.08;
  let bMid = demoPlaying ? 0.64 : 0.06;
  let bTreble = demoPlaying ? 0.56 : 0.05;
  let auraEnabled = root.dataset.aura !== 'off';

  // Sleep timer state
  let sleepEndsAt = 0;
  let sleepInterval = null;
  let preFadeVolume = userVolume;

  function resolveInitialStreamUrl() {
    if (mountSelect && mountSelect.value) {
      return mountSelect.value;
    }
    if (typeof station.listen_url === 'string' && station.listen_url) {
      return station.listen_url;
    }
    if (Array.isArray(station.mounts) && station.mounts.length > 0) {
      const def = station.mounts.find((m) => m && m.is_default && m.url) || station.mounts[0];
      return (def && def.url) || '';
    }
    return '';
  }

  function readStoredVolume() {
    try {
      const raw = window.localStorage.getItem('mpp_volume');
      const parsed = raw !== null ? Number(raw) : NaN;
      if (Number.isFinite(parsed) && parsed >= 0 && parsed <= 1) {
        return parsed;
      }
    } catch {
      // ignore
    }
    return 0.85;
  }

  function saveStoredVolume(vol) {
    try {
      window.localStorage.setItem('mpp_volume', String(vol));
    } catch {
      // ignore
    }
  }

  function safeHttpOrRelativeUrl(url) {
    if (typeof url !== 'string') {
      return '';
    }
    const trimmed = url.trim();
    if (!trimmed) {
      return '';
    }
    if (trimmed.startsWith('/') && !trimmed.startsWith('//')) {
      return trimmed;
    }
    try {
      const parsed = new URL(trimmed, window.location.origin);
      return parsed.protocol === 'https:' || parsed.protocol === 'http:' ? parsed.href : '';
    } catch {
      return '';
    }
  }

  function setFeedback(message) {
    if (feedbackEl) {
      feedbackEl.textContent = message;
    }
  }

  function announce(message) {
    if (srAnnouncer && message) {
      srAnnouncer.textContent = message;
    }
  }

  // ── Harmonic Album-Art Color Extraction (for artwork aura & play halo) ─────

  function hexToRgb(hex) {
    const clean = (hex || '#e8a849').replace('#', '');
    const full = clean.length === 6 ? clean : 'e8a849';
    return [
      parseInt(full.slice(0, 2), 16),
      parseInt(full.slice(2, 4), 16),
      parseInt(full.slice(4, 6), 16),
    ];
  }

  function rgbToHex(r, g, b) {
    const clamp = (v) => Math.max(0, Math.min(255, Math.round(v)));
    return '#' + [clamp(r), clamp(g), clamp(b)].map((v) => v.toString(16).padStart(2, '0')).join('');
  }

  function isLightTheme() {
    const t = root.dataset.theme || 'dark';
    if (t === 'light') {
      return true;
    }
    if (t === 'auto') {
      return window.matchMedia('(prefers-color-scheme: light)').matches;
    }
    return false;
  }

  function applyAuraTriad(c1, c2, c3) {
    root.style.setProperty('--aura-c1', c1);
    root.style.setProperty('--aura-c2', c2);
    root.style.setProperty('--aura-c3', c3);
  }

  function applyFallbackAuraColors() {
    const accent = getComputedStyle(root).getPropertyValue('--accent').trim() || '#e8a849';
    applyAuraTriad('#38bdf8', '#c084fc', accent);
  }

  function extractAuraColorsFromArt(url) {
    if (!url) {
      applyFallbackAuraColors();
      return;
    }
    const probe = new Image();
    probe.crossOrigin = 'anonymous';
    probe.decoding = 'async';
    probe.onload = () => {
      try {
        const c = document.createElement('canvas');
        c.width = 16;
        c.height = 16;
        const ctx = c.getContext('2d', { willReadFrequently: true });
        if (!ctx) {
          applyFallbackAuraColors();
          return;
        }
        ctx.drawImage(probe, 0, 0, 16, 16);
        const data = ctx.getImageData(0, 0, 16, 16).data;
        const buckets = [
          { r: 0, g: 0, b: 0, n: 0 },
          { r: 0, g: 0, b: 0, n: 0 },
          { r: 0, g: 0, b: 0, n: 0 },
        ];
        for (let y = 0; y < 16; y++) {
          const bIdx = y < 5 ? 0 : y < 11 ? 1 : 2;
          for (let x = 0; x < 16; x++) {
            const i = (y * 16 + x) * 4;
            const r = data[i], g = data[i + 1], b = data[i + 2];
            const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;
            if (lum < 26 || lum > 238) {
              continue;
            }
            buckets[bIdx].r += r;
            buckets[bIdx].g += g;
            buckets[bIdx].b += b;
            buckets[bIdx].n += 1;
          }
        }
        const [ar, ag, ab] = hexToRgb(getComputedStyle(root).getPropertyValue('--accent').trim() || '#e8a849');
        const resolved = buckets.map((bk) => {
          if (bk.n === 0) {
            return rgbToHex(ar, ag, ab);
          }
          const r = bk.r / bk.n, g = bk.g / bk.n, b = bk.b / bk.n;
          const avg = (r + g + b) / 3;
          return rgbToHex(avg + (r - avg) * 1.4, avg + (g - avg) * 1.4, avg + (b - avg) * 1.4);
        });
        applyAuraTriad(resolved[0], resolved[1], resolved[2]);
      } catch {
        applyFallbackAuraColors();
      }
    };
    probe.onerror = () => applyFallbackAuraColors();
    probe.src = url;
  }

  // ── 4-Color 60fps Fluid Gemini Live Horizon Wave (<canvas>) ────────────────

  function initWebAudioAnalyser() {
    if (sourceNode || !audio || !audio.hasAttribute('crossorigin')) {
      return;
    }
    const AudioContextCtor = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextCtor) {
      fftMode = 'harmonic';
      return;
    }
    try {
      audioCtx = new AudioContextCtor();
      analyser = audioCtx.createAnalyser();
      analyser.fftSize = 256;
      analyser.smoothingTimeConstant = 0.72;
      sourceNode = audioCtx.createMediaElementSource(audio);
      sourceNode.connect(analyser);
      analyser.connect(audioCtx.destination);
      freqData = new Uint8Array(analyser.frequencyBinCount);
      fftMode = 'webaudio';
    } catch {
      fftMode = 'harmonic';
    }
  }

  function damp(cur, target) {
    // Snappy attack (0.38), silky decay (0.10)
    return cur + (target - cur) * (target > cur ? 0.38 : 0.1);
  }

  function sampleAudioBands() {
    const active = wantsPlay || demoPlaying;
    if (!active) {
      bBass = damp(bBass, 0.08);
      bMid = damp(bMid, 0.06);
      bTreble = damp(bTreble, 0.05);
      return;
    }

    if (reducedMotion.matches) {
      bBass = 0.42;
      bMid = 0.38;
      bTreble = 0.32;
      return;
    }

    let usedLive = false;
    if (wantsPlay && fftMode === 'webaudio' && analyser && freqData && audio && !audio.paused) {
      analyser.getByteFrequencyData(freqData);
      // Sample rate typically 44.1/48kHz, fftSize 256 -> ~172-187Hz/bin
      const bassEnd = Math.min(3, freqData.length);
      const midEnd = Math.min(13, freqData.length);
      const trebleEnd = Math.min(44, freqData.length);
      let sB = 0, sM = 0, sT = 0;
      for (let i = 0; i < bassEnd; i++) sB += freqData[i];
      for (let i = bassEnd; i < midEnd; i++) sM += freqData[i];
      for (let i = midEnd; i < trebleEnd; i++) sT += freqData[i];
      const total = sB + sM + sT;
      if (total > 20) {
        const tB = Math.min(1, (sB / (bassEnd * 255)) * 1.45);
        const tM = Math.min(1, (sM / (Math.max(1, midEnd - bassEnd) * 255)) * 1.75);
        const tT = Math.min(1, (sT / (Math.max(1, trebleEnd - midEnd) * 255)) * 2.2);
        bBass = damp(bBass, tB);
        bMid = damp(bMid, tM);
        bTreble = damp(bTreble, tT);
        usedLive = true;
      }
    }

    if (!usedLive) {
      // Expressive multi-harmonic breathing wave (CORS fallback & ?demo_playing=1)
      const pulse = Math.pow(Math.sin(waveTime * 2.3) * 0.5 + 0.5, 1.4);
      const swell = Math.sin(waveTime * 1.15 + 0.7) * 0.5 + 0.5;
      const shimmer = Math.sin(waveTime * 3.7 + 1.9) * 0.5 + 0.5;
      bBass = damp(bBass, 0.42 + pulse * 0.46);
      bMid = damp(bMid, 0.36 + swell * 0.42 + pulse * 0.14);
      bTreble = damp(bTreble, 0.28 + shimmer * 0.45);
    }
  }

  function drawHorizonWave() {
    if (!horizonCanvas) {
      return;
    }
    const ctx = horizonCanvas.getContext('2d');
    if (!ctx) {
      return;
    }

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const rect = horizonCanvas.getBoundingClientRect();
    const w = Math.max(160, Math.round(rect.width));
    const h = Math.max(36, Math.round(rect.height));

    if (horizonCanvas.width !== w * dpr || horizonCanvas.height !== h * dpr) {
      horizonCanvas.width = w * dpr;
      horizonCanvas.height = h * dpr;
    }

    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, w, h);

    if (!auraEnabled) {
      return;
    }

    const active = wantsPlay || demoPlaying;
    const light = isLightTheme();
    const accent = getComputedStyle(root).getPropertyValue('--accent').trim() || '#e8a849';

    // 4 vivid distinct Gemini/Siri prismatic hues
    const curtains = [
      { color: '#38bdf8', center: 0.26, spread: 0.24, amp: 0.52 + bBass * 0.56, phase: 0.0, speed: 1.05, drift: 0.06 },
      { color: '#4f8bff', center: 0.46, spread: 0.26, amp: 0.58 + bMid * 0.52, phase: 1.7, speed: 1.32, drift: 0.07 },
      { color: '#c084fc', center: 0.66, spread: 0.24, amp: 0.48 + bTreble * 0.58, phase: 3.1, speed: 1.18, drift: 0.06 },
      { color: accent, center: 0.80, spread: 0.21, amp: 0.40 + bBass * 0.48, phase: 4.4, speed: 0.92, drift: 0.05 },
    ];

    ctx.save();
    ctx.globalCompositeOperation = light ? 'source-over' : 'screen';

    for (const c of curtains) {
      const cx = w * (c.center + Math.sin(waveTime * c.speed + c.phase) * c.drift);
      const rx = w * c.spread * (0.9 + bMid * 0.18);
      const peakH = h * (active ? 0.84 : 0.22) * c.amp;

      // Soft vertical-radial luminous gradient curtain rising from y = h (flush seam)
      const grad = ctx.createRadialGradient(cx, h, 2, cx, h - peakH * 0.18, Math.max(rx, peakH * 1.15));
      const [rr, gg, bb] = hexToRgb(c.color);
      const alphaCore = light ? (active ? 0.44 : 0.12) : (active ? 0.72 : 0.16);
      const alphaMid = light ? (active ? 0.2 : 0.05) : (active ? 0.34 : 0.06);
      grad.addColorStop(0, `rgba(${rr}, ${gg}, ${bb}, ${alphaCore})`);
      grad.addColorStop(0.45, `rgba(${rr}, ${gg}, ${bb}, ${alphaMid})`);
      grad.addColorStop(1, `rgba(${rr}, ${gg}, ${bb}, 0)`);

      ctx.fillStyle = grad;
      ctx.beginPath();
      ctx.moveTo(0, h);
      const steps = 40;
      for (let i = 0; i <= steps; i++) {
        const u = i / steps;
        const x = u * w;
        const dist = (x - cx) / Math.max(1, rx);
        const gauss = Math.exp(-dist * dist * 1.9);
        const ripple =
          1 +
          0.16 * Math.sin(u * Math.PI * 6 + waveTime * c.speed * 2.2 + c.phase) +
          0.08 * Math.cos(u * Math.PI * 10 - waveTime * 2.8);
        const y = Math.max(0, h - peakH * gauss * ripple);
        ctx.lineTo(x, y);
      }
      ctx.lineTo(w, h);
      ctx.closePath();
      ctx.fill();
    }

    // Crisp luminous prismatic horizon seam baseline (fades smoothly to transparent at both ends)
    const seamY = h - 1.5;
    const seamGrad = ctx.createLinearGradient(0, seamY, w, seamY);
    seamGrad.addColorStop(0, 'rgba(56, 189, 248, 0)');
    seamGrad.addColorStop(0.18, `rgba(56, 189, 248, ${active ? (light ? 0.78 : 0.95) : 0.25})`);
    seamGrad.addColorStop(0.42, `rgba(79, 139, 255, ${active ? (light ? 0.85 : 1) : 0.25})`);
    seamGrad.addColorStop(0.68, `rgba(192, 132, 252, ${active ? (light ? 0.8 : 0.95) : 0.22})`);
    seamGrad.addColorStop(0.86, `rgba(${hexToRgb(accent).join(', ')}, ${active ? (light ? 0.72 : 0.9) : 0.2})`);
    seamGrad.addColorStop(1, 'rgba(232, 168, 73, 0)');

    ctx.fillStyle = seamGrad;
    ctx.fillRect(0, h - (isEmbed ? 2.5 : 2), w, isEmbed ? 2.5 : 2);
    ctx.restore();
  }

  function stepFrame() {
    if (document.hidden) {
      waveRaf = 0;
      return;
    }

    const active = wantsPlay || demoPlaying;
    if (active && !reducedMotion.matches) {
      waveTime += 0.024;
    }
    sampleAudioBands();

    const energy = Math.min(1, bBass * 0.45 + bMid * 0.35 + bTreble * 0.2);
    root.style.setProperty('--aura-energy', energy.toFixed(3));
    root.style.setProperty('--aura-bass', bBass.toFixed(3));

    drawHorizonWave();

    if (active && !reducedMotion.matches && auraEnabled) {
      waveRaf = window.requestAnimationFrame(stepFrame);
    } else {
      waveRaf = 0;
    }
  }

  function ensureWaveRunning() {
    if (wantsPlay && fftMode === 'harmonic' && !sourceNode && audio && audio.hasAttribute('crossorigin')) {
      initWebAudioAnalyser();
    }
    if (waveRaf === 0) {
      waveRaf = window.requestAnimationFrame(stepFrame);
    }
  }

  // ── Media & Metadata ───────────────────────────────────────────────────────

  if (stationLogoImg) {
    stationLogoImg.addEventListener('error', () => {
      stationLogoImg.hidden = true;
      if (stationMonogram) {
        stationMonogram.hidden = false;
      }
    });
  }

  function getFallbackArtChain() {
    const candidates = [station.default_art_url, branding.logo_url];
    const seen = new Set();
    const chain = [];
    for (const raw of candidates) {
      const safe = safeHttpOrRelativeUrl(raw || '');
      if (safe && !seen.has(safe)) {
        seen.add(safe);
        chain.push(safe);
      }
    }
    return chain;
  }

  function urlsMatch(a, b) {
    if (!a || !b) return false;
    if (a === b) return true;
    try {
      return new URL(a, window.location.origin).href === new URL(b, window.location.origin).href;
    } catch {
      return false;
    }
  }

  if (trackArt) {
    trackArt.addEventListener('error', () => {
      const chain = getFallbackArtChain();
      const failedSrc = trackArt.getAttribute('src') || trackArt.currentSrc || '';
      while (heroFallbackIndex < chain.length) {
        const next = chain[heroFallbackIndex++];
        if (!urlsMatch(next, failedSrc)) {
          currentArtUrl = next;
          trackArt.src = next;
          setAmbientBackdrop(next);
          extractAuraColorsFromArt(next);
          return;
        }
      }
      trackArt.classList.add('is-empty');
      if (artPlaceholder) {
        artPlaceholder.hidden = false;
      }
    });
    trackArt.addEventListener('load', () => {
      if (trackArt.getAttribute('src')) {
        trackArt.classList.remove('is-empty');
        if (artPlaceholder) {
          artPlaceholder.hidden = true;
        }
      }
    });
  }

  function setAmbientBackdrop(url) {
    if (!ambientA || !ambientB || !url) {
      return;
    }
    const cssUrl = `url("${url.replace(/"/g, '%22').replace(/\\/g, '%5C')}")`;
    const incoming = activeAmbient === 'a' ? ambientB : ambientA;
    const outgoing = activeAmbient === 'a' ? ambientA : ambientB;

    const img = new Image();
    img.decoding = 'async';
    img.onload = () => {
      incoming.style.backgroundImage = cssUrl;
      incoming.classList.add('is-active');
      outgoing.classList.remove('is-active');
      activeAmbient = activeAmbient === 'a' ? 'b' : 'a';
    };
    img.src = url;
  }

  function applyTrackArtwork(url) {
    const safeUrl = safeHttpOrRelativeUrl(url) || getFallbackArtChain()[0] || '';
    if (!safeUrl || safeUrl === currentArtUrl) {
      return;
    }
    heroFallbackIndex = 0;
    currentArtUrl = safeUrl;
    if (trackArt) {
      trackArt.src = safeUrl;
    }
    setAmbientBackdrop(safeUrl);
    extractAuraColorsFromArt(safeUrl);
  }

  function applyStatus(isOnline, isLiveDj) {
    if (!statusPill || !statusText) {
      return;
    }
    statusPill.classList.remove('is-loading', 'is-live', 'is-offline');
    if (isOnline) {
      statusPill.classList.add('is-live');
      statusText.textContent = isLiveDj ? 'ON AIR' : 'LIVE';
    } else {
      statusPill.classList.add('is-offline');
      statusText.textContent = 'OFFLINE';
    }
  }

  function formatRelativeTime(unixSeconds) {
    const ts = Number(unixSeconds);
    if (!Number.isFinite(ts) || ts <= 0) {
      return '';
    }
    const diff = Math.max(0, Math.floor(Date.now() / 1000) - ts);
    if (diff < 60) {
      return 'Now';
    }
    if (diff < 3600) {
      return `${Math.floor(diff / 60)}m ago`;
    }
    if (diff < 86400) {
      return `${Math.floor(diff / 3600)}h ago`;
    }
    return `${Math.floor(diff / 86400)}d ago`;
  }

  function renderHistory(items) {
    if (!historyList || !Array.isArray(items)) {
      return;
    }
    const fallbackChain = getFallbackArtChain();
    const fallbackArt = fallbackChain[0] || '';
    const frag = document.createDocumentFragment();
    const visible = items.slice(0, 8);

    historyList.classList.toggle('has-more', visible.length > 4);

    if (visible.length === 0) {
      const empty = document.createElement('li');
      empty.className = 'history-empty';
      empty.textContent = 'No recent songs yet.';
      frag.appendChild(empty);
      historyList.replaceChildren(frag);
      return;
    }

    for (const entry of visible) {
      const song = (entry && entry.song) || {};
      const title = String(song.title || song.text || 'Untitled track');
      const artist = String(song.artist || station.name || '');
      const art = safeHttpOrRelativeUrl(song.art || '') || fallbackArt;

      const li = document.createElement('li');
      li.className = 'history-item';

      const img = document.createElement('img');
      img.className = 'history-thumb';
      img.alt = '';
      img.width = 44;
      img.height = 44;
      img.loading = 'lazy';
      img.decoding = 'async';
      img.dataset.fbIdx = '0';
      img.addEventListener('error', () => {
        const failedSrc = img.getAttribute('src') || img.currentSrc || '';
        let idx = Number(img.dataset.fbIdx || 0);
        while (idx < fallbackChain.length) {
          const next = fallbackChain[idx++];
          if (!urlsMatch(next, failedSrc)) {
            img.dataset.fbIdx = String(idx);
            img.src = next;
            return;
          }
        }
        img.dataset.fbIdx = String(idx);
        img.style.visibility = 'hidden';
      });
      if (art) {
        img.src = art;
      } else {
        img.style.visibility = 'hidden';
      }

      const meta = document.createElement('div');
      meta.className = 'history-meta';

      const titleEl = document.createElement('p');
      titleEl.className = 'history-title';
      titleEl.textContent = title;

      const artistEl = document.createElement('p');
      artistEl.className = 'history-artist';
      artistEl.textContent = artist;

      meta.append(titleEl, artistEl);

      const timeEl = document.createElement('span');
      timeEl.className = 'history-time';
      timeEl.textContent = formatRelativeTime(entry.played_at);

      li.append(img, meta, timeEl);
      frag.appendChild(li);
    }

    historyList.replaceChildren(frag);
  }

  function updateMediaSession(title, artist, album, artUrl) {
    if (!('mediaSession' in navigator) || typeof MediaMetadata !== 'function') {
      return;
    }
    const artwork = artUrl
      ? [
          { src: artUrl, sizes: '256x256' },
          { src: artUrl, sizes: '512x512' },
        ]
      : [];
    try {
      navigator.mediaSession.metadata = new MediaMetadata({
        title: title || station.name || 'Live Radio',
        artist: artist || station.name || '',
        album: album || station.name || '',
        artwork,
      });
    } catch {
      // ignore
    }
  }

  function applyNowPlaying(data) {
    if (!data || typeof data !== 'object') {
      return;
    }
    const isOnline = Boolean(data.is_online !== false);
    const liveObj = data.live || {};
    const isLiveDj = Boolean(liveObj.is_live);
    applyStatus(isOnline, isLiveDj);

    if (listenerCount && data.listeners && typeof data.listeners.current === 'number') {
      listenerCount.textContent = data.listeners.current.toLocaleString();
    }

    const song = (data.now_playing && data.now_playing.song) || {};
    const title = String(song.title || song.text || station.name || 'Live Stream');
    const artist = String(song.artist || (isLiveDj && liveObj.streamer_name ? `DJ ${liveObj.streamer_name}` : (station.name || '')));
    const album = String(song.album || '');
    const artUrl = safeHttpOrRelativeUrl(song.art || '') || safeHttpOrRelativeUrl(station.default_art_url || '');

    const key = `${title}|${artist}|${artUrl}`;
    if (key !== lastTrackKey) {
      lastTrackKey = key;
      if (trackTitle) trackTitle.textContent = title;
      if (trackArtist) trackArtist.textContent = artist;
      if (trackAlbum) {
        trackAlbum.textContent = album;
        trackAlbum.hidden = album === '';
      }
      if (artUrl) applyTrackArtwork(artUrl);
      updateMediaSession(title, artist, album, artUrl);
      if (!isEmbed) {
        document.title = `${title} — ${station.name || 'Live Radio'}`;
      }
      announce(`Now playing: ${title}${artist ? ` by ${artist}` : ''}`);
    }

    if (Array.isArray(data.song_history)) {
      renderHistory(data.song_history);
    }
  }

  async function fetchNowPlaying() {
    const apiUrl = safeHttpOrRelativeUrl(station.nowplaying_api_url || '');
    if (!apiUrl) {
      return;
    }
    try {
      const response = await fetch(apiUrl, { cache: 'no-store', credentials: 'same-origin' });
      if (!response.ok) {
        return;
      }
      applyNowPlaying(await response.json());
    } catch {
      // ignore transient poll failures
    }
  }

  function startPolling() {
    stopPolling();
    if (document.hidden) {
      return;
    }
    fetchNowPlaying();
    pollTimer = window.setInterval(fetchNowPlaying, 10000);
  }

  function stopPolling() {
    if (pollTimer !== null) {
      window.clearInterval(pollTimer);
      pollTimer = null;
    }
  }

  // ── Volume & Mute ──────────────────────────────────────────────────────────

  function syncVolumeUI() {
    const effective = isMuted ? 0 : userVolume;
    if (audio) {
      audio.volume = effective;
      audio.muted = isMuted;
    }
    if (volumeSlider) {
      const pct = Math.round(effective * 100);
      volumeSlider.value = String(pct);
      volumeSlider.style.setProperty('--vol-progress', `${pct}%`);
    }
    if (muteBtn) {
      muteBtn.classList.toggle('is-muted', isMuted || effective === 0);
      muteBtn.setAttribute('aria-pressed', String(isMuted || effective === 0));
      muteBtn.setAttribute('aria-label', isMuted || effective === 0 ? 'Unmute audio' : 'Mute audio');
    }
  }

  if (volumeSlider) {
    volumeSlider.addEventListener('input', () => {
      const next = Math.max(0, Math.min(1, Number(volumeSlider.value) / 100));
      userVolume = next;
      isMuted = next === 0;
      saveStoredVolume(userVolume);
      syncVolumeUI();
    });
  }

  if (muteBtn) {
    muteBtn.addEventListener('click', () => {
      if (isMuted || userVolume === 0) {
        isMuted = false;
        if (userVolume === 0) {
          userVolume = 0.7;
          saveStoredVolume(userVolume);
        }
      } else {
        isMuted = true;
      }
      syncVolumeUI();
    });
  }

  // ── Playback & Reconnect Backoff ───────────────────────────────────────────

  function setPlayState(state) {
    if (!playBtn) return;
    playBtn.classList.remove('is-playing', 'is-loading');
    document.body.classList.remove('is-playing');
    document.body.dataset.playing = 'false';

    if (state === 'playing') {
      playBtn.classList.add('is-playing');
      playBtn.setAttribute('aria-pressed', 'true');
      playBtn.setAttribute('aria-label', 'Pause stream');
      document.body.classList.add('is-playing');
      document.body.dataset.playing = 'true';
      if ('mediaSession' in navigator) navigator.mediaSession.playbackState = 'playing';
      ensureWaveRunning();
    } else if (state === 'loading') {
      playBtn.classList.add('is-loading');
      playBtn.setAttribute('aria-pressed', 'true');
      playBtn.setAttribute('aria-label', 'Connecting to stream');
      document.body.dataset.playing = 'true';
      ensureWaveRunning();
    } else {
      playBtn.setAttribute('aria-pressed', 'false');
      playBtn.setAttribute('aria-label', 'Play stream');
      if ('mediaSession' in navigator) navigator.mediaSession.playbackState = 'paused';
      stepFrame();
    }
  }

  function clearReconnectTimer() {
    if (reconnectTimer !== null) {
      window.clearTimeout(reconnectTimer);
      reconnectTimer = null;
    }
  }

  function scheduleReconnect() {
    if (!wantsPlay || reconnectAttempts >= 6) {
      if (reconnectAttempts >= 6) {
        wantsPlay = false;
        setPlayState('paused');
        setFeedback('Stream disconnected. Press play to retry.');
      }
      return;
    }
    const delays = [1500, 3000, 6000, 10000, 15000, 20000];
    const delay = delays[Math.min(reconnectAttempts, delays.length - 1)];
    reconnectAttempts += 1;
    setPlayState('loading');
    setFeedback(`Reconnecting… (${reconnectAttempts}/6)`);
    clearReconnectTimer();
    reconnectTimer = window.setTimeout(() => {
      if (wantsPlay) startAudio(streamUrl);
    }, delay);
  }

  function startAudio(url) {
    if (!audio || !url) {
      setFeedback('Stream URL is unavailable.');
      return;
    }
    clearReconnectTimer();
    wantsPlay = true;
    setPlayState('loading');
    setFeedback('Connecting…');
    syncVolumeUI();

    if (!retriedWithoutCors) {
      audio.crossOrigin = 'anonymous';
    }
    const cacheBusted = url.includes('?') ? `${url}&_mpp=${Date.now()}` : `${url}?_mpp=${Date.now()}`;
    audio.src = cacheBusted;
    audio.load();

    // Synchronously initialize/resume AudioContext inside user gesture
    initWebAudioAnalyser();
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    ensureWaveRunning();

    const playPromise = audio.play();
    if (playPromise && typeof playPromise.then === 'function') {
      playPromise
        .then(() => {
          reconnectAttempts = 0;
          setPlayState('playing');
          setFeedback('');
          if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
          }
        })
        .catch(() => {
          if (!retriedWithoutCors && audio.hasAttribute('crossorigin')) {
            retriedWithoutCors = true;
            audio.removeAttribute('crossorigin');
            fftMode = 'harmonic';
            startAudio(url);
            return;
          }
          setPlayState('paused');
          wantsPlay = false;
          setFeedback('Tap play again to start audio.');
        });
    }
  }

  function stopAudio() {
    wantsPlay = false;
    clearReconnectTimer();
    if (audio) {
      audio.pause();
      audio.removeAttribute('src');
      audio.load();
    }
    setPlayState('paused');
    setFeedback('');
  }

  if (playBtn) {
    playBtn.addEventListener('click', () => {
      if (wantsPlay) {
        stopAudio();
      } else {
        reconnectAttempts = 0;
        startAudio(streamUrl);
      }
    });
  }

  if (audio) {
    audio.addEventListener('playing', () => {
      if (wantsPlay) {
        reconnectAttempts = 0;
        setPlayState('playing');
        setFeedback('');
      }
    });
    audio.addEventListener('waiting', () => {
      if (wantsPlay) {
        setPlayState('loading');
        setFeedback('Buffering…');
      }
    });
    audio.addEventListener('pause', () => {
      if (!wantsPlay) setPlayState('paused');
    });
    audio.addEventListener('error', () => {
      if (!wantsPlay) return;
      if (!retriedWithoutCors && audio.hasAttribute('crossorigin')) {
        retriedWithoutCors = true;
        audio.removeAttribute('crossorigin');
        fftMode = 'harmonic';
        startAudio(streamUrl);
        return;
      }
      scheduleReconnect();
    });
    audio.addEventListener('stalled', () => {
      if (wantsPlay && audio.readyState < 3) {
        setFeedback('Connection slow — buffering…');
      }
    });
  }

  if (mountSelect) {
    mountSelect.addEventListener('change', () => {
      streamUrl = mountSelect.value;
      retriedWithoutCors = false;
      if (wantsPlay) startAudio(streamUrl);
    });
  }

  if ('mediaSession' in navigator) {
    try {
      navigator.mediaSession.setActionHandler('play', () => { if (!wantsPlay) startAudio(streamUrl); });
      navigator.mediaSession.setActionHandler('pause', () => stopAudio());
      navigator.mediaSession.setActionHandler('stop', () => stopAudio());
    } catch {
      // ignore
    }
  }

  // ── History Collapse ───────────────────────────────────────────────────────

  if (historyToggleBtn && historyList) {
    historyToggleBtn.addEventListener('click', () => {
      const next = historyToggleBtn.getAttribute('aria-expanded') !== 'true';
      historyToggleBtn.setAttribute('aria-expanded', String(next));
      historyToggleBtn.textContent = next ? 'Hide' : 'Show';
      historyList.hidden = !next;
    });
  }

  // ── Native Dialogs (with Safari closedby fallback) ─────────────────────────

  function attachDialogFallback(dialog) {
    if (!dialog) return;
    dialog.addEventListener('close', () => {
      dialog.returnValue = '';
    });
    if (!('closedBy' in HTMLDialogElement.prototype) && dialog.getAttribute('closedby') === 'any') {
      const outside = (e) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e); });
      dialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e)) dialog.close(); });
    }
  }

  // Sleep Timer
  function formatCountdown(ms) {
    const totalSec = Math.max(0, Math.ceil(ms / 1000));
    return `${String(Math.floor(totalSec / 60)).padStart(2, '0')}:${String(totalSec % 60).padStart(2, '0')}`;
  }

  function clearSleepTimer(restoreVol = false) {
    sleepEndsAt = 0;
    if (sleepInterval !== null) {
      window.clearInterval(sleepInterval);
      sleepInterval = null;
    }
    if (sleepBadge) sleepBadge.hidden = true;
    if (sleepCancelBtn) sleepCancelBtn.hidden = true;
    if (sleepDialogStatus) sleepDialogStatus.textContent = 'Timer is off.';
    document.querySelectorAll('.sleep-preset-btn').forEach((b) => b.classList.remove('is-active'));
    if (restoreVol) {
      userVolume = preFadeVolume;
      syncVolumeUI();
    }
  }

  function startSleepTimer(minutes) {
    clearSleepTimer(false);
    preFadeVolume = userVolume;
    sleepEndsAt = Date.now() + minutes * 60 * 1000;
    if (sleepBadge) sleepBadge.hidden = false;
    if (sleepCancelBtn) sleepCancelBtn.hidden = false;
    document.querySelectorAll('.sleep-preset-btn').forEach((b) => {
      b.classList.toggle('is-active', Number(b.dataset.sleepMinutes) === minutes);
    });
    const tick = () => {
      const remaining = sleepEndsAt - Date.now();
      if (remaining <= 0) {
        stopAudio();
        clearSleepTimer(true);
        setFeedback('Sleep timer ended — playback paused.');
        announce('Sleep timer ended. Playback paused.');
        return;
      }
      const label = formatCountdown(remaining);
      if (sleepCountdown) sleepCountdown.textContent = label;
      if (sleepDialogStatus) sleepDialogStatus.textContent = `Stopping in ${label}`;
      if (remaining < 15000 && audio && wantsPlay && !isMuted) {
        audio.volume = Math.max(0, preFadeVolume * (remaining / 15000));
      }
    };
    tick();
    sleepInterval = window.setInterval(tick, 1000);
    announce(`Sleep timer set for ${minutes} minutes.`);
  }

  if (sleepOpenBtn && sleepDialog) {
    attachDialogFallback(sleepDialog);
    sleepOpenBtn.addEventListener('click', () => sleepDialog.showModal());
    sleepDialog.querySelectorAll('.sleep-preset-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const mins = Number(btn.dataset.sleepMinutes || 0);
        if (mins > 0) startSleepTimer(mins);
      });
    });
    if (sleepCancelBtn) {
      sleepCancelBtn.addEventListener('click', () => {
        clearSleepTimer(true);
        announce('Sleep timer cancelled.');
      });
    }
  }

  // Share & Embed Dialog
  async function copyFromTarget(targetId, feedbackNode) {
    const el = document.getElementById(targetId);
    if (!el) return;
    const text = el.value || el.textContent || '';
    try {
      await navigator.clipboard.writeText(text);
    } catch {
      el.select();
      document.execCommand('copy');
    }
    if (feedbackNode) {
      feedbackNode.textContent = 'Copied to clipboard';
      window.setTimeout(() => {
        if (feedbackNode.textContent === 'Copied to clipboard') feedbackNode.textContent = '';
      }, 2200);
    }
  }

  if (shareOpenBtn && shareDialog) {
    attachDialogFallback(shareDialog);
    shareOpenBtn.addEventListener('click', () => {
      if (shareCopyFeedback) shareCopyFeedback.textContent = '';
      shareDialog.showModal();
    });
    shareDialog.querySelectorAll('.copy-btn').forEach((btn) => {
      btn.addEventListener('click', () => copyFromTarget(btn.dataset.copyTarget, shareCopyFeedback));
    });
  }

  // ── PWA Service Worker Registration & Install Prompt ───────────────────────

  const pwaSwUrl = safeHttpOrRelativeUrl(station.pwa_sw_url || '');
  const isStandalone =
    window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent || '') && !window.MSStream;

  if (!isEmbed && station.pwa_enabled !== false && pwaSwUrl && 'serviceWorker' in navigator) {
    navigator.serviceWorker
      .register(pwaSwUrl, { scope: `/play/${encodeURIComponent(station.short_name || '')}` })
      .catch(() => {});
  }

  if (installAppBtn && !isStandalone && station.pwa_enabled !== false) {
    window.addEventListener('beforeinstallprompt', (e) => {
      e.preventDefault();
      deferredInstallPrompt = e;
      installAppBtn.hidden = false;
    });

    if (isIos) {
      installAppBtn.hidden = false;
    }

    if (iosInstallDialog) {
      attachDialogFallback(iosInstallDialog);
    }

    installAppBtn.addEventListener('click', async () => {
      if (deferredInstallPrompt) {
        deferredInstallPrompt.prompt();
        try {
          await deferredInstallPrompt.userChoice;
        } catch {
          // ignore
        }
        deferredInstallPrompt = null;
        installAppBtn.hidden = true;
      } else if (isIos && iosInstallDialog) {
        iosInstallDialog.showModal();
      }
    });
  }

  // ── Same-Origin Admin Live Preview Hook ────────────────────────────────────

  window.__mppApplyPreview = (patch) => {
    if (!patch || typeof patch !== 'object') return;
    if (typeof patch.accent_color === 'string' && /^#[0-9a-fA-F]{6}$/.test(patch.accent_color)) {
      root.style.setProperty('--accent', patch.accent_color);
      drawHorizonWave();
    }
    if (typeof patch.theme === 'string' && ['dark', 'light', 'auto'].includes(patch.theme)) {
      root.dataset.theme = patch.theme;
      drawHorizonWave();
    }
    if (typeof patch.tagline === 'string' && stationTagline) {
      stationTagline.textContent = patch.tagline;
      stationTagline.hidden = patch.tagline.trim() === '';
    }
    if (typeof patch.custom_footer === 'string' && customFooter) {
      customFooter.textContent = patch.custom_footer;
      customFooter.hidden = patch.custom_footer.trim() === '';
    }
    if (typeof patch.show_visualizer === 'boolean') {
      auraEnabled = patch.show_visualizer;
      root.dataset.aura = auraEnabled ? 'on' : 'off';
      drawHorizonWave();
      if (auraEnabled) ensureWaveRunning();
    }
    if (typeof patch.show_history === 'boolean' && historyPanel) {
      historyPanel.hidden = !patch.show_history;
      if (playerGrid) playerGrid.classList.toggle('is-centered', !patch.show_history);
    }
    if (typeof patch.show_listeners === 'boolean' && listenerPill) {
      listenerPill.hidden = !patch.show_listeners;
    }
    if (typeof patch.show_sleep_timer === 'boolean' && sleepOpenBtn) {
      sleepOpenBtn.hidden = !patch.show_sleep_timer;
    }
  };

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      stopPolling();
      if (waveRaf) {
        window.cancelAnimationFrame(waveRaf);
        waveRaf = 0;
      }
    } else {
      startPolling();
      ensureWaveRunning();
    }
  });

  window.addEventListener('resize', () => {
    drawHorizonWave();
  });

  window.addEventListener('pagehide', () => {
    stopPolling();
    clearReconnectTimer();
    if (sleepInterval !== null) window.clearInterval(sleepInterval);
    if (waveRaf) window.cancelAnimationFrame(waveRaf);
  });

  // Boot
  if (branding.accent_color && /^#[0-9a-fA-F]{6}$/.test(branding.accent_color)) {
    root.style.setProperty('--accent', branding.accent_color);
  }
  applyFallbackAuraColors();
  const initialArt = safeHttpOrRelativeUrl(station.default_art_url || '');
  if (initialArt) extractAuraColorsFromArt(initialArt);
  syncVolumeUI();
  if (demoPlaying) {
    setPlayState('playing');
    if (installAppBtn) installAppBtn.hidden = false;
  } else {
    drawHorizonWave();
  }
  startPolling();
})();
