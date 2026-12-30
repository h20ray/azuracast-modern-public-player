/* Modern Public Player — Runtime (Full Page + Embed Widget)
 * Zero external dependencies, strict CSP safe, CORS-resilient playback & visualizer.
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
  const visualizerWrap = document.getElementById('visualizer-wrap');
  const visualizerCanvas = document.getElementById('visualizer-canvas');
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

  // Visualizer state
  let audioCtx = null;
  let analyser = null;
  let sourceNode = null;
  let freqData = null;
  let vizMode = 'fallback'; // 'webaudio' | 'fallback'
  let vizRaf = 0;
  let vizPhase = 0;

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
      // Storage blocked (e.g. sandboxed iframe)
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

  // Logo graceful fallback
  if (stationLogoImg) {
    stationLogoImg.addEventListener('error', () => {
      stationLogoImg.hidden = true;
      if (stationMonogram) {
        stationMonogram.hidden = false;
      }
    });
  }

  // Album art graceful fallback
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
      return 'Just now';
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

    if (items.length === 0) {
      const empty = document.createElement('li');
      empty.className = 'history-empty';
      empty.textContent = 'No recent songs yet.';
      frag.appendChild(empty);
      historyList.replaceChildren(frag);
      return;
    }

    for (const entry of items.slice(0, 10)) {
      const song = (entry && entry.song) || {};
      const title = String(song.title || song.text || 'Untitled track');
      const artist = String(song.artist || station.name || '');
      const art = safeHttpOrRelativeUrl(song.art || '') || fallbackArt;

      const li = document.createElement('li');
      li.className = 'history-item';

      const img = document.createElement('img');
      img.className = 'history-thumb';
      img.alt = '';
      img.width = 46;
      img.height = 46;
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
      // Ignore MediaMetadata errors on older browsers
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
      // Keep current metadata silently on transient poll errors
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

    if (state === 'playing') {
      playBtn.classList.add('is-playing');
      playBtn.setAttribute('aria-pressed', 'true');
      playBtn.setAttribute('aria-label', 'Pause stream');
      document.body.classList.add('is-playing');
      if ('mediaSession' in navigator) {
        navigator.mediaSession.playbackState = 'playing';
      }
    } else if (state === 'loading') {
      playBtn.classList.add('is-loading');
      playBtn.setAttribute('aria-pressed', 'true');
      playBtn.setAttribute('aria-label', 'Connecting to stream');
    } else {
      playBtn.setAttribute('aria-pressed', 'false');
      playBtn.setAttribute('aria-label', 'Play stream');
      if ('mediaSession' in navigator) {
        navigator.mediaSession.playbackState = 'paused';
      }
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

    ensureVisualizerRunning();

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
          // If CORS blocks playback on a stream without CORS headers, retry once without crossorigin
          if (!retriedWithoutCors && audio.hasAttribute('crossorigin')) {
            retriedWithoutCors = true;
            audio.removeAttribute('crossorigin');
            vizMode = 'fallback';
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
      // Retry once without CORS attribute in case stream host omits Access-Control-Allow-Origin
      if (!retriedWithoutCors && audio.hasAttribute('crossorigin')) {
        retriedWithoutCors = true;
        audio.removeAttribute('crossorigin');
        vizMode = 'fallback';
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
      if (wantsPlay) {
        startAudio(streamUrl);
      }
    });
  }

  // Media Session handlers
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
      // Unsupported action handler
    }
  }

  // ── Audio Visualizer (Web Audio + Safe Fallback) ───────────────────────────

  function initWebAudioAnalyser() {
    if (sourceNode || !audio || !audio.hasAttribute('crossorigin')) {
      return;
    }
    const AudioContextCtor = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextCtor) {
      vizMode = 'fallback';
      return;
    }
    try {
      audioCtx = new AudioContextCtor();
      analyser = audioCtx.createAnalyser();
      analyser.fftSize = 128;
      analyser.smoothingTimeConstant = 0.78;
      sourceNode = audioCtx.createMediaElementSource(audio);
      sourceNode.connect(analyser);
      analyser.connect(audioCtx.destination);
      freqData = new Uint8Array(analyser.frequencyBinCount);
      vizMode = 'webaudio';
    } catch {
      vizMode = 'fallback';
    }
  }

  function getAccentColor() {
    return getComputedStyle(root).getPropertyValue('--accent').trim() || '#6366f1';
  }

  function drawVisualizerFrame() {
    if (!visualizerCanvas || !visualizerWrap || visualizerWrap.hidden) {
      vizRaf = 0;
      return;
    }
    const ctx = visualizerCanvas.getContext('2d');
    if (!ctx) {
      vizRaf = 0;
      return;
    }

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const rect = visualizerCanvas.getBoundingClientRect();
    const width = Math.max(120, Math.round(rect.width));
    const height = Math.max(16, Math.round(rect.height));

    if (visualizerCanvas.width !== width * dpr || visualizerCanvas.height !== height * dpr) {
      visualizerCanvas.width = width * dpr;
      visualizerCanvas.height = height * dpr;
    }

    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);

    const bars = isEmbed ? 26 : 36;
    const gap = isEmbed ? 3 : 5;
    const barW = Math.max(2, (width - gap * (bars - 1)) / bars);
    const accent = getAccentColor();

    let useLive = false;
    if (vizMode === 'webaudio' && analyser && freqData && wantsPlay && !audio.paused) {
      analyser.getByteFrequencyData(freqData);
      let energy = 0;
      for (let i = 0; i < freqData.length; i++) {
        energy += freqData[i];
      }
      useLive = energy > 12;
    }

    vizPhase += wantsPlay && !reducedMotion.matches ? 0.085 : 0.02;

    const grad = ctx.createLinearGradient(0, height, 0, 0);
    grad.addColorStop(0, accent);
    grad.addColorStop(1, '#ffffff');
    ctx.fillStyle = grad;

    for (let i = 0; i < bars; i++) {
      let norm;
      if (useLive) {
        const binIdx = Math.min(freqData.length - 1, Math.floor((i / bars) * (freqData.length * 0.72)));
        norm = freqData[binIdx] / 255;
      } else if (wantsPlay && !reducedMotion.matches) {
        const waveA = Math.sin(vizPhase * 1.4 + i * 0.42) * 0.34;
        const waveB = Math.cos(vizPhase * 2.1 - i * 0.28) * 0.24;
        const env = 0.55 + 0.45 * Math.sin((i / (bars - 1)) * Math.PI);
        norm = Math.max(0.14, Math.min(0.96, (0.48 + waveA + waveB) * env));
      } else {
        const env = 0.35 + 0.65 * Math.sin((i / (bars - 1)) * Math.PI);
        norm = 0.16 * env + 0.06;
      }

      const barH = Math.max(3, Math.round(norm * (height - 4)));
      const x = i * (barW + gap);
      const y = (height - barH) / 2;

      ctx.globalAlpha = wantsPlay ? 0.92 : 0.42;
      ctx.beginPath();
      if (typeof ctx.roundRect === 'function') {
        ctx.roundRect(x, y, barW, barH, Math.min(barW / 2, 4));
      } else {
        ctx.rect(x, y, barW, barH);
      }
      ctx.fill();
    }

    ctx.globalAlpha = 1;

    if (!document.hidden && !reducedMotion.matches) {
      vizRaf = window.requestAnimationFrame(drawVisualizerFrame);
    } else {
      vizRaf = 0;
    }
  }

  function ensureVisualizerRunning() {
    if (!visualizerCanvas || !visualizerWrap || visualizerWrap.hidden) {
      return;
    }
    if (wantsPlay && vizMode === 'fallback' && !sourceNode && audio && audio.hasAttribute('crossorigin')) {
      initWebAudioAnalyser();
    }
    if (vizRaf === 0) {
      vizRaf = window.requestAnimationFrame(drawVisualizerFrame);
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

  // ── Native Dialog Helper (with closedby fallback for Safari) ───────────────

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

      // Gentle 15s fade-out before pausing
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
    sleepOpenBtn.addEventListener('click', () => {
      sleepDialog.showModal();
    });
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

  // ── Share & Embed Modal ────────────────────────────────────────────────────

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
      feedbackNode.textContent = 'Copied to clipboard!';
      window.setTimeout(() => {
        if (feedbackNode.textContent === 'Copied to clipboard!') {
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

  // ── Same-Origin Admin Live Preview Hook (no postMessage risk) ──────────────

  window.__mppApplyPreview = (patch) => {
    if (!patch || typeof patch !== 'object') {
      return;
    }
    if (typeof patch.accent_color === 'string' && /^#[0-9a-fA-F]{6}$/.test(patch.accent_color)) {
      root.style.setProperty('--accent', patch.accent_color);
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
    if (typeof patch.show_visualizer === 'boolean' && visualizerWrap) {
      visualizerWrap.hidden = !patch.show_visualizer;
      if (patch.show_visualizer) {
        ensureVisualizerRunning();
      }
    }
    if (typeof patch.show_history === 'boolean' && historyPanel) {
      historyPanel.hidden = !patch.show_history;
      if (playerGrid) {
        playerGrid.classList.toggle('is-single-col', !patch.show_history);
      }
    }
    if (typeof patch.show_listeners === 'boolean' && listenerPill) {
      listenerPill.hidden = !patch.show_listeners;
    }
    if (typeof patch.show_sleep_timer === 'boolean' && sleepOpenBtn) {
      sleepOpenBtn.hidden = !patch.show_sleep_timer;
    }
  };

  // Visibility & lifecycle
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      stopPolling();
      if (vizRaf) {
        window.cancelAnimationFrame(vizRaf);
        vizRaf = 0;
      }
    } else {
      startPolling();
      ensureVisualizerRunning();
    }
  });

  window.addEventListener('pagehide', () => {
    stopPolling();
    clearReconnectTimer();
    if (sleepInterval !== null) {
      window.clearInterval(sleepInterval);
    }
    if (vizRaf) {
      window.cancelAnimationFrame(vizRaf);
    }
  });

  // Boot
  if (branding.accent_color && /^#[0-9a-fA-F]{6}$/.test(branding.accent_color)) {
    root.style.setProperty('--accent', branding.accent_color);
  }
  syncVolumeUI();
  drawVisualizerFrame();
  startPolling();
})();
