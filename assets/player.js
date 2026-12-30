/* Modern Public Player — v2.1.0 Runtime
 * Apple Intelligence / Gemini Live Audio-Reactive Ambient Aura + Luminous Play Halo.
 * Zero vertical equalizer bars, zero external dependencies, strict CSP & CORS resilient.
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
  const playerGrid = document.getElementById('main-player');

  // State
  let streamUrl = resolveInitialStreamUrl();
  let wantsPlay = false;
  let isMuted = false;
  let userVolume = readStoredVolume();
  let currentArtUrl = '';
  let activeAmbient = 'a';
  let lastTrackKey = '';
  let pollTimer = null;
  let reconnectTimer = null;
  let reconnectAttempts = 0;
  let retriedWithoutCors = false;

  // Audio-Reactive Ambient Aura state
  let audioCtx = null;
  let analyser = null;
  let sourceNode = null;
  let freqData = null;
  let auraMode = 'breath'; // 'webaudio' | 'breath'
  let auraRaf = 0;
  let auraPhase = 0;
  let curEnergy = demoPlaying ? 0.82 : 0.22;
  let curBass = demoPlaying ? 0.74 : 0.14;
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
      // Storage blocked
    }
    return 0.85;
  }

  function saveStoredVolume(vol) {
    try {
      window.localStorage.setItem('mpp_volume', String(vol));
    } catch {
      // Ignore storage errors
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

  // ── Harmonic Album-Art Color Extraction (offscreen 16x16 canvas) ───────────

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
    return (
      '#' +
      [clamp(r), clamp(g), clamp(b)]
        .map((v) => v.toString(16).padStart(2, '0'))
        .join('')
    );
  }

  function boostSaturation(r, g, b, boost = 1.25) {
    const avg = (r + g + b) / 3;
    return [
      avg + (r - avg) * boost,
      avg + (g - avg) * boost,
      avg + (b - avg) * boost,
    ];
  }

  function applyAuraTriad(c1, c2, c3) {
    root.style.setProperty('--aura-c1', c1);
    root.style.setProperty('--aura-c2', c2);
    root.style.setProperty('--aura-c3', c3);
  }

  function applyFallbackAuraColors() {
    const accent = getComputedStyle(root).getPropertyValue('--accent').trim() || '#e8a849';
    const [r, g, b] = hexToRgb(accent);
    const c1 = rgbToHex(r, g, b);
    const c2 = rgbToHex(r * 0.65 + 70, g * 0.85 + 55, Math.min(255, b * 0.9 + 85));
    const c3 = rgbToHex(Math.min(255, r * 0.85 + 35), g * 0.7 + 40, b * 0.6 + 60);
    applyAuraTriad(c1, c2, c3);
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

        // Bucket upper-half, mid-band, and lower-half colors for harmonious gradient orbs
        const buckets = [
          { r: 0, g: 0, b: 0, n: 0 },
          { r: 0, g: 0, b: 0, n: 0 },
          { r: 0, g: 0, b: 0, n: 0 },
        ];
        for (let y = 0; y < 16; y++) {
          const bIdx = y < 5 ? 0 : y < 11 ? 1 : 2;
          for (let x = 0; x < 16; x++) {
            const i = (y * 16 + x) * 4;
            const r = data[i];
            const g = data[i + 1];
            const b = data[i + 2];
            const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;
            // Skip near-black and blown-out white pixels so orbs stay luminous
            if (lum < 28 || lum > 238) {
              continue;
            }
            buckets[bIdx].r += r;
            buckets[bIdx].g += g;
            buckets[bIdx].b += b;
            buckets[bIdx].n += 1;
          }
        }

        const accentHex = getComputedStyle(root).getPropertyValue('--accent').trim() || '#e8a849';
        const fallbackRgb = hexToRgb(accentHex);

        const resolved = buckets.map((bk, idx) => {
          if (bk.n === 0) {
            return rgbToHex(fallbackRgb[0], fallbackRgb[1], fallbackRgb[2]);
          }
          const [sr, sg, sb] = boostSaturation(bk.r / bk.n, bk.g / bk.n, bk.b / bk.n, idx === 2 ? 1.3 : 1.38);
          return rgbToHex(sr, sg, sb);
        });

        // Blend subtle warmth from station accent into orb 3 so identity remains cohesive
        applyAuraTriad(resolved[0], resolved[1], resolved[2]);
      } catch {
        applyFallbackAuraColors();
      }
    };
    probe.onerror = () => applyFallbackAuraColors();
    probe.src = url;
  }

  // ── Audio-Reactive Ambient Aura Animation Loop ─────────────────────────────

  function initWebAudioAnalyser() {
    if (sourceNode || !audio || !audio.hasAttribute('crossorigin')) {
      return;
    }
    const AudioContextCtor = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextCtor) {
      auraMode = 'breath';
      return;
    }
    try {
      audioCtx = new AudioContextCtor();
      analyser = audioCtx.createAnalyser();
      analyser.fftSize = 128;
      analyser.smoothingTimeConstant = 0.82;
      sourceNode = audioCtx.createMediaElementSource(audio);
      sourceNode.connect(analyser);
      analyser.connect(audioCtx.destination);
      freqData = new Uint8Array(analyser.frequencyBinCount);
      auraMode = 'webaudio';
    } catch {
      auraMode = 'breath';
    }
  }

  function stepAura() {
    if (!auraEnabled || document.hidden) {
      auraRaf = 0;
      return;
    }

    const active = wantsPlay || demoPlaying;
    let targetEnergy = 0.22;
    let targetBass = 0.14;

    if (active && !reducedMotion.matches) {
      let usedLive = false;
      if (wantsPlay && auraMode === 'webaudio' && analyser && freqData && audio && !audio.paused) {
        analyser.getByteFrequencyData(freqData);
        let bassSum = 0;
        let totalSum = 0;
        const bassBins = Math.min(8, freqData.length);
        for (let i = 0; i < freqData.length; i++) {
          totalSum += freqData[i];
          if (i < bassBins) {
            bassSum += freqData[i];
          }
        }
        if (totalSum > 14) {
          targetBass = Math.min(1, bassSum / (bassBins * 255) * 1.45);
          targetEnergy = Math.min(1, totalSum / (freqData.length * 255) * 1.9);
          usedLive = true;
        }
      }

      if (!usedLive) {
        // Calm organic multi-sine breathing envelope (CORS fallback & demo playing)
        auraPhase += 0.022;
        const slow = Math.sin(auraPhase) * 0.5 + 0.5;
        const mid = Math.sin(auraPhase * 1.7 + 1.1) * 0.5 + 0.5;
        targetEnergy = 0.62 + slow * 0.26 + mid * 0.12;
        targetBass = 0.48 + slow * 0.34;
      }
    } else if (active && reducedMotion.matches) {
      targetEnergy = 0.68;
      targetBass = 0.4;
    }

    // Smooth lerp damping (0.12)
    curEnergy += (targetEnergy - curEnergy) * 0.12;
    curBass += (targetBass - curBass) * 0.12;

    root.style.setProperty('--aura-energy', curEnergy.toFixed(3));
    root.style.setProperty('--aura-bass', curBass.toFixed(3));

    if (active && !reducedMotion.matches) {
      auraRaf = window.requestAnimationFrame(stepAura);
    } else {
      auraRaf = 0;
    }
  }

  function ensureAuraRunning() {
    if (!auraEnabled) {
      return;
    }
    if (wantsPlay && auraMode === 'breath' && !sourceNode && audio && audio.hasAttribute('crossorigin')) {
      initWebAudioAnalyser();
    }
    if (auraRaf === 0) {
      auraRaf = window.requestAnimationFrame(stepAura);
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

  if (trackArt) {
    trackArt.addEventListener('error', () => {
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
    const safeUrl = safeHttpOrRelativeUrl(url) || safeHttpOrRelativeUrl(station.default_art_url || '');
    if (!safeUrl || safeUrl === currentArtUrl) {
      return;
    }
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
    const fallbackArt = safeHttpOrRelativeUrl(station.default_art_url || '');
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
      img.width = 40;
      img.height = 40;
      img.loading = 'lazy';
      img.decoding = 'async';
      if (art) {
        img.src = art;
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
          { src: artUrl, sizes: '600x600' },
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
      // Ignore MediaMetadata errors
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
      if (trackTitle) {
        trackTitle.textContent = title;
      }
      if (trackArtist) {
        trackArtist.textContent = artist;
      }
      if (trackAlbum) {
        if (album) {
          trackAlbum.textContent = album;
          trackAlbum.hidden = false;
        } else {
          trackAlbum.textContent = '';
          trackAlbum.hidden = true;
        }
      }
      if (artUrl) {
        applyTrackArtwork(artUrl);
      }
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
      const data = await response.json();
      applyNowPlaying(data);
    } catch {
      // Keep current state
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
    if (!playBtn) {
      return;
    }
    playBtn.classList.remove('is-playing', 'is-loading');
    document.body.classList.remove('is-playing');
    document.body.dataset.playing = 'false';

    if (state === 'playing') {
      playBtn.classList.add('is-playing');
      playBtn.setAttribute('aria-pressed', 'true');
      playBtn.setAttribute('aria-label', 'Pause stream');
      document.body.classList.add('is-playing');
      document.body.dataset.playing = 'true';
      if ('mediaSession' in navigator) {
        navigator.mediaSession.playbackState = 'playing';
      }
      ensureAuraRunning();
    } else if (state === 'loading') {
      playBtn.classList.add('is-loading');
      playBtn.setAttribute('aria-pressed', 'true');
      playBtn.setAttribute('aria-label', 'Connecting to stream');
      document.body.dataset.playing = 'true';
      ensureAuraRunning();
    } else {
      playBtn.setAttribute('aria-pressed', 'false');
      playBtn.setAttribute('aria-label', 'Play stream');
      if ('mediaSession' in navigator) {
        navigator.mediaSession.playbackState = 'paused';
      }
      stepAura();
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
      if (!wantsPlay) {
        return;
      }
      startAudio(streamUrl);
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

    const cacheBusted = url.includes('?') ? `${url}&_mpp=${Date.now()}` : `${url}?_mpp=${Date.now()}`;
    audio.src = cacheBusted;
    audio.load();

    ensureAuraRunning();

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
            auraMode = 'breath';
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
      if (!wantsPlay) {
        setPlayState('paused');
      }
    });
    audio.addEventListener('error', () => {
      if (!wantsPlay) {
        return;
      }
      if (!retriedWithoutCors && audio.hasAttribute('crossorigin')) {
        retriedWithoutCors = true;
        audio.removeAttribute('crossorigin');
        auraMode = 'breath';
        startAudio(url);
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
      if (wantsPlay) {
        startAudio(streamUrl);
      }
    });
  }

  if ('mediaSession' in navigator) {
    try {
      navigator.mediaSession.setActionHandler('play', () => {
        if (!wantsPlay) {
          startAudio(streamUrl);
        }
      });
      navigator.mediaSession.setActionHandler('pause', () => stopAudio());
      navigator.mediaSession.setActionHandler('stop', () => stopAudio());
    } catch {
      // Unsupported
    }
  }

  // ── History Collapse ───────────────────────────────────────────────────────

  if (historyToggleBtn && historyList) {
    historyToggleBtn.addEventListener('click', () => {
      const expanded = historyToggleBtn.getAttribute('aria-expanded') === 'true';
      const next = !expanded;
      historyToggleBtn.setAttribute('aria-expanded', String(next));
      historyToggleBtn.textContent = next ? 'Hide' : 'Show';
      historyList.hidden = !next;
    });
  }

  // ── Native Dialog Helpers ──────────────────────────────────────────────────

  function attachDialogFallback(dialog) {
    if (!dialog) {
      return;
    }
    dialog.addEventListener('close', () => {
      dialog.returnValue = '';
    });
    if (!('closedBy' in HTMLDialogElement.prototype) && dialog.getAttribute('closedby') === 'any') {
      const outside = (e) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => {
        pressedOutside = outside(e);
      });
      dialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && outside(e)) {
          dialog.close();
        }
      });
    }
  }

  // ── Sleep Timer ────────────────────────────────────────────────────────────

  function formatCountdown(ms) {
    const totalSec = Math.max(0, Math.ceil(ms / 1000));
    const mins = Math.floor(totalSec / 60);
    const secs = totalSec % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
  }

  function clearSleepTimer(restoreVol = false) {
    sleepEndsAt = 0;
    if (sleepInterval !== null) {
      window.clearInterval(sleepInterval);
      sleepInterval = null;
    }
    if (sleepBadge) {
      sleepBadge.hidden = true;
    }
    if (sleepCancelBtn) {
      sleepCancelBtn.hidden = true;
    }
    if (sleepDialogStatus) {
      sleepDialogStatus.textContent = 'Timer is off.';
    }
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

    if (sleepBadge) {
      sleepBadge.hidden = false;
    }
    if (sleepCancelBtn) {
      sleepCancelBtn.hidden = false;
    }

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
      if (sleepCountdown) {
        sleepCountdown.textContent = label;
      }
      if (sleepDialogStatus) {
        sleepDialogStatus.textContent = `Stopping in ${label}`;
      }

      if (remaining < 15000 && audio && wantsPlay && !isMuted) {
        const ratio = Math.max(0, remaining / 15000);
        audio.volume = Math.max(0, preFadeVolume * ratio);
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
        if (mins > 0) {
          startSleepTimer(mins);
        }
      });
    });
    if (sleepCancelBtn) {
      sleepCancelBtn.addEventListener('click', () => {
        clearSleepTimer(true);
        announce('Sleep timer cancelled.');
      });
    }
  }

  // ── Share & Embed Dialog ───────────────────────────────────────────────────

  async function copyFromTarget(targetId, feedbackNode) {
    const el = document.getElementById(targetId);
    if (!el) {
      return;
    }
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
        if (feedbackNode.textContent === 'Copied to clipboard') {
          feedbackNode.textContent = '';
        }
      }, 2200);
    }
  }

  if (shareOpenBtn && shareDialog) {
    attachDialogFallback(shareDialog);
    shareOpenBtn.addEventListener('click', () => {
      if (shareCopyFeedback) {
        shareCopyFeedback.textContent = '';
      }
      shareDialog.showModal();
    });
    shareDialog.querySelectorAll('.copy-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        copyFromTarget(btn.dataset.copyTarget, shareCopyFeedback);
      });
    });
  }

  // ── Same-Origin Admin Live Preview Hook ────────────────────────────────────

  window.__mppApplyPreview = (patch) => {
    if (!patch || typeof patch !== 'object') {
      return;
    }
    if (typeof patch.accent_color === 'string' && /^#[0-9a-fA-F]{6}$/.test(patch.accent_color)) {
      root.style.setProperty('--accent', patch.accent_color);
      if (!currentArtUrl) {
        applyFallbackAuraColors();
      }
    }
    if (typeof patch.theme === 'string' && ['dark', 'light', 'auto'].includes(patch.theme)) {
      root.dataset.theme = patch.theme;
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
      if (auraEnabled) {
        ensureAuraRunning();
      }
    }
    if (typeof patch.show_history === 'boolean' && historyPanel) {
      historyPanel.hidden = !patch.show_history;
      if (playerGrid) {
        playerGrid.classList.toggle('is-centered', !patch.show_history);
      }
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
      if (auraRaf) {
        window.cancelAnimationFrame(auraRaf);
        auraRaf = 0;
      }
    } else {
      startPolling();
      ensureAuraRunning();
    }
  });

  window.addEventListener('pagehide', () => {
    stopPolling();
    clearReconnectTimer();
    if (sleepInterval !== null) {
      window.clearInterval(sleepInterval);
    }
    if (auraRaf) {
      window.cancelAnimationFrame(auraRaf);
    }
  });

  // Boot
  if (branding.accent_color && /^#[0-9a-fA-F]{6}$/.test(branding.accent_color)) {
    root.style.setProperty('--accent', branding.accent_color);
  }
  applyFallbackAuraColors();
  const initialArt = safeHttpOrRelativeUrl(station.default_art_url || '');
  if (initialArt) {
    extractAuraColorsFromArt(initialArt);
  }
  syncVolumeUI();
  if (demoPlaying) {
    setPlayState('playing');
    root.style.setProperty('--aura-energy', '0.86');
    root.style.setProperty('--aura-bass', '0.78');
  } else {
    root.style.setProperty('--aura-energy', '0.22');
    root.style.setProperty('--aura-bass', '0.14');
  }
  startPolling();
})();
