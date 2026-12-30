<?php
declare(strict_types=1);

/**
 * Modern Public Player — Full Page Template (v2.0.0 Editorial Edition)
 *
 * Expected variables (via extract):
 * - array $station
 * - array $branding
 * - bool $embed
 * - string $assetsBase
 * - string $bootstrapJson
 * - string $pageUrl
 * - string $ogImageUrl
 * - string $pageTitle
 * - string $pageDescription
 */

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$safeUrl = static function (mixed $url): string {
    $u = trim((string) $url);
    if ($u === '') {
        return '';
    }
    if (str_starts_with($u, '/') && !str_starts_with($u, '//')) {
        return $u;
    }
    $scheme = strtolower((string) parse_url($u, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $u : '';
};

$stationName = (string) ($branding['station_name'] ?? $station['name'] ?? 'Radio Station');
$shortName = (string) ($branding['short_name'] ?? $station['short_name'] ?? '');
$tagline = (string) ($branding['tagline'] ?? $station['description'] ?? '');
$logoUrl = $safeUrl($branding['logo_url'] ?? '');
$customFooter = (string) ($branding['custom_footer'] ?? '');

$rawAccent = (string) ($branding['accent_color'] ?? '#e8a849');
$accentColor = preg_match('/^#[0-9a-fA-F]{6}$/', $rawAccent) === 1 ? strtolower($rawAccent) : '#e8a849';

$rawTheme = (string) ($branding['theme'] ?? 'dark');
$theme = in_array($rawTheme, ['dark', 'light', 'auto'], true) ? $rawTheme : 'dark';

$showVisualizer = (bool) ($branding['show_visualizer'] ?? true);
$showHistory = (bool) ($branding['show_history'] ?? true);
$showListeners = (bool) ($branding['show_listeners'] ?? true);
$showSleepTimer = (bool) ($branding['show_sleep_timer'] ?? true);

$socialsRaw = is_array($branding['socials'] ?? null) ? $branding['socials'] : [];
$socialMeta = [
    'instagram' => ['label' => 'Instagram', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.65"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.65"/><circle cx="17.5" cy="6.5" r="1.1" fill="currentColor"/></svg>'],
    'tiktok' => ['label' => 'TikTok', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 3v11.1a3.6 3.6 0 1 1-2.6-3.46V7.7a6.4 6.4 0 1 0 5.4 6.32V8.9a7.7 7.7 0 0 0 4.2 1.25V7.35A4.9 4.9 0 0 1 17.3 3h-2.8Z" fill="currentColor"/></svg>'],
    'whatsapp' => ['label' => 'WhatsApp', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3Z" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linejoin="round"/><path d="M9.1 8.6c.2-.4.5-.4.7-.4h.6c.2 0 .4.1.5.4l.7 1.7c.1.2 0 .4-.1.6l-.5.6c-.1.1-.2.3-.1.5.4.8 1.2 1.6 2.1 2.1.2.1.4 0 .5-.1l.6-.5c.2-.1.4-.2.6-.1l1.7.7c.3.1.4.3.4.5v.6c0 .2 0 .5-.4.7-.6.4-1.5.6-2.4.3a8.8 8.8 0 0 1-4.8-4.8c-.3-.9-.1-1.8.3-2.4Z" fill="currentColor"/></svg>'],
    'youtube' => ['label' => 'YouTube', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5.5" width="19" height="13" rx="4" fill="none" stroke="currentColor" stroke-width="1.65"/><path d="M10.2 9.4v5.2l4.8-2.6-4.8-2.6Z" fill="currentColor"/></svg>'],
    'x' => ['label' => 'X', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.2 3h2.9l-6.3 7.2L22 21h-5.8l-4.5-6-5.2 6H3.6l6.7-7.7L3.3 3h5.9l4.1 5.4L18.2 3Zm-1 16.3h1.6L8.2 4.6H6.5l10.7 14.7Z" fill="currentColor"/></svg>'],
    'website' => ['label' => 'Website', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.65"/><path d="M3 12h18M12 3a13.5 13.5 0 0 1 0 18M12 3a13.5 13.5 0 0 0 0 18" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'],
];

$activeSocials = [];
foreach ($socialMeta as $key => $meta) {
    $href = $safeUrl($socialsRaw[$key] ?? '');
    if ($href !== '') {
        $activeSocials[$key] = ['href' => $href, 'label' => $meta['label'], 'icon' => $meta['icon']];
    }
}

$initials = '';
$words = preg_split('/\s+/u', trim($stationName)) ?: [];
foreach ($words as $w) {
    if ($w === '') {
        continue;
    }
    $initials .= function_exists('mb_substr') && function_exists('mb_strtoupper')
        ? mb_strtoupper(mb_substr($w, 0, 1))
        : strtoupper(substr($w, 0, 1));
    if (strlen($initials) >= 2) {
        break;
    }
}
if ($initials === '') {
    $initials = 'FM';
}

$mounts = is_array($station['mounts'] ?? null) ? $station['mounts'] : [];
$defaultArtUrl = $safeUrl($station['default_art_url'] ?? '');
$ogImageSafe = $safeUrl($ogImageUrl ?? '') ?: $defaultArtUrl;
$pageUrlSafe = $safeUrl($pageUrl ?? '');
$publicUrlSafe = $safeUrl($station['public_url'] ?? '') ?: $pageUrlSafe;
$embedUrlSafe = $safeUrl($station['embed_url'] ?? '');
$embedSnippet = $embedUrlSafe !== ''
    ? '<iframe src="' . $embedUrlSafe . '" title="' . $stationName . ' Player" width="100%" height="156" style="border:0;border-radius:18px;overflow:hidden;" allow="autoplay; encrypted-media" loading="lazy"></iframe>'
    : '';
$assetsBaseSafe = rtrim($safeUrl($assetsBase ?? '/play-assets') ?: '/play-assets', '/');
$assetVer = static function (string $file): string {
    $path = dirname(__DIR__) . '/assets/' . $file;
    $mtime = is_file($path) ? @filemtime($path) : false;
    return $mtime !== false ? ('?v=' . $mtime) : '';
};
$themeMetaContent = $theme === 'light' ? 'light' : ($theme === 'dark' ? 'dark' : 'light dark');
$pwaEnabled = (bool) ($station['pwa_enabled'] ?? $branding['pwa_enabled'] ?? true);
$pwaName = trim((string) ($branding['pwa_name'] ?? '')) ?: $stationName;
$pwaThemeRaw = (string) ($branding['pwa_theme_color'] ?? '#0b0c10');
$pwaThemeColor = preg_match('/^#[0-9a-fA-F]{6}$/', $pwaThemeRaw) === 1 ? strtolower($pwaThemeRaw) : '#0b0c10';
$pwaManifestUrl = $safeUrl($station['pwa_manifest_url'] ?? '');
$pwaIcon192 = $safeUrl($station['pwa_icon_192_url'] ?? '') ?: $logoUrl;
$faviconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="#111114"/><text x="32" y="40" text-anchor="middle" font-family="system-ui,-apple-system,sans-serif" font-size="24" font-weight="700" fill="#f4f3ef">' . htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</text><circle cx="49" cy="15" r="5" fill="' . $accentColor . '"/></svg>';
$faviconDataUri = 'data:image/svg+xml,' . rawurlencode($faviconSvg);
?>
<!doctype html>
<html lang="en" data-theme="<?= $e($theme) ?>" data-mode="full" data-aura="<?= $showVisualizer ? 'on' : 'off' ?>" style="--accent: <?= $e($accentColor) ?>;">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="<?= $e($themeMetaContent) ?>">
  <meta name="theme-color" content="<?= $e($pwaEnabled ? $pwaThemeColor : $accentColor) ?>">
<?php if ($pwaEnabled && $pwaManifestUrl !== ''): ?>
  <link rel="manifest" href="<?= $e($pwaManifestUrl) ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="<?= $e($pwaName) ?>">
<?php endif; ?>
<?php if ($pwaEnabled && $pwaIcon192 !== ''): ?>
  <link rel="icon" href="<?= $e($pwaIcon192) ?>">
  <link rel="apple-touch-icon" href="<?= $e($pwaIcon192) ?>">
<?php elseif ($logoUrl !== ''): ?>
  <link rel="icon" href="<?= $e($logoUrl) ?>">
  <link rel="apple-touch-icon" href="<?= $e($logoUrl) ?>">
<?php else: ?>
  <link rel="icon" type="image/svg+xml" href="<?= $e($faviconDataUri) ?>">
<?php endif; ?>
  <title><?= $e($pageTitle ?? ($stationName . ' — Live Radio')) ?></title>
  <meta name="description" content="<?= $e($pageDescription ?? ($tagline !== '' ? $tagline : ('Listen live to ' . $stationName))) ?>">
<?php if ($pageUrlSafe !== ''): ?>
  <link rel="canonical" href="<?= $e($pageUrlSafe) ?>">
  <meta property="og:url" content="<?= $e($pageUrlSafe) ?>">
<?php endif; ?>
  <meta property="og:type" content="music.radio_station">
  <meta property="og:title" content="<?= $e($pageTitle ?? $stationName) ?>">
  <meta property="og:description" content="<?= $e($pageDescription ?? $tagline) ?>">
<?php if ($ogImageSafe !== ''): ?>
  <meta property="og:image" content="<?= $e($ogImageSafe) ?>">
  <meta name="twitter:image" content="<?= $e($ogImageSafe) ?>">
<?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <link rel="stylesheet" href="<?= $e($assetsBaseSafe . '/player.css' . $assetVer('player.css')) ?>">
  <script type="application/json" id="player-bootstrap"><?= $bootstrapJson ?></script>
</head>
<body>
  <a href="#main-player" class="skip-link visually-hidden">Skip to player</a>

  <!-- Multi-layer ambient artwork mesh + subtle film grain -->
  <div class="ambient-stage" aria-hidden="true">
    <div class="ambient-layer is-active" id="ambient-layer-a"<?php if ($defaultArtUrl !== ''): ?> style="background-image: url('<?= $e($defaultArtUrl) ?>');"<?php endif; ?>></div>
    <div class="ambient-layer" id="ambient-layer-b"></div>
    <div class="ambient-accent-wash"></div>
    <div class="ambient-scrim"></div>
    <div class="ambient-grain"></div>
  </div>

  <div class="stage-shell">
    <!-- Quiet Broadcast Masthead -->
    <header class="masthead">
      <div class="brand-cluster">
        <div class="station-mark" id="station-logo-wrap">
<?php if ($logoUrl !== ''): ?>
          <img
            src="<?= $e($logoUrl) ?>"
            alt="<?= $e($stationName) ?> logo"
            class="station-logo"
            id="station-logo-img"
            width="38"
            height="38"
            decoding="async"
          >
          <span class="station-monogram" id="station-monogram" hidden aria-hidden="true"><?= $e($initials) ?></span>
<?php else: ?>
          <img src="" alt="" class="station-logo" id="station-logo-img" width="38" height="38" hidden>
          <span class="station-monogram" id="station-monogram" aria-hidden="true"><?= $e($initials) ?></span>
<?php endif; ?>
        </div>
        <div class="brand-copy">
          <h1 class="station-name" id="station-name"><?= $e($stationName) ?></h1>
          <p class="station-tagline" id="station-tagline"<?= $tagline === '' ? ' hidden' : '' ?>><?= $e($tagline) ?></p>
        </div>
      </div>

      <div class="masthead-meta">
        <span class="on-air-signal is-loading" id="status-pill" aria-live="polite">
          <span class="signal-dot" aria-hidden="true"></span>
          <span id="status-text">LIVE</span>
        </span>

        <span class="listener-readout" id="listener-pill"<?= $showListeners ? '' : ' hidden' ?> aria-label="Current listeners">
          <span id="listener-count">—</span>
          <span class="listener-label">listening</span>
        </span>

<?php if ($pwaEnabled): ?>
        <button type="button" class="action-pill mobile-install-pill" id="install-app-btn" hidden aria-label="Install app">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4.5-4.5M12 15l-4.5-4.5M5 17v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span>Install App</span>
        </button>
<?php endif; ?>
        <button type="button" class="tonal-icon-btn" id="open-share-btn" aria-label="Share and embed player" title="Share &amp; Embed">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0-12L7.5 7.5M12 3l4.5 4.5M5 13v5a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
      </div>
    </header>

    <!-- Asymmetric Editorial Broadcast Stage -->
    <main id="main-player" class="broadcast-stage<?= $showHistory ? '' : ' is-centered' ?>">
      <!-- Left: Museum-Framed Hero Artwork + Audio-Reactive Ambient Aura -->
      <div class="artwork-column">
        <div class="artwork-stage">
          <div class="artwork-aura" id="artwork-aura" aria-hidden="true">
            <span class="aura-orb aura-orb-1"></span>
            <span class="aura-orb aura-orb-2"></span>
            <span class="aura-orb aura-orb-3"></span>
          </div>
          <div class="artwork-pedestal" id="art-frame">
            <img
              src="<?= $e($defaultArtUrl) ?>"
              alt="Album artwork"
              class="artwork-img<?= $defaultArtUrl === '' ? ' is-empty' : '' ?>"
              id="track-art"
              width="600"
              height="600"
              decoding="async"
            >
            <div class="art-placeholder" id="art-placeholder" aria-hidden="true"<?= $defaultArtUrl !== '' ? ' hidden' : '' ?>>
              <svg viewBox="0 0 24 24"><path d="M9 18V6l11-2v12" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/><circle cx="6.5" cy="18" r="2.5" fill="none" stroke="currentColor" stroke-width="1.35"/><circle cx="17.5" cy="16" r="2.5" fill="none" stroke="currentColor" stroke-width="1.35"/></svg>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Typography, Transport, Hairline Visualizer & History Shelf -->
      <section class="editorial-column" aria-label="Now playing and controls">
        <div class="track-header">
          <div class="eyebrow-row">
            <span class="eyebrow" id="live-badge-label">NOW PLAYING</span>
            <span class="eyebrow-album" id="track-album" hidden></span>
            <span class="sleep-readout" id="sleep-badge" hidden aria-live="polite">
              <svg viewBox="0 0 24 24" class="icon-xs" aria-hidden="true"><circle cx="12" cy="13" r="7.5" fill="none" stroke="currentColor" stroke-width="1.85"/><path d="M12 9v4l2.5 1.5M5 4.5 2.5 7M19 4.5 21.5 7" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <span id="sleep-countdown"></span>
            </span>
          </div>
          <h2 class="hero-title" id="track-title">Connecting to stream…</h2>
          <p class="hero-artist" id="track-artist"><?= $e($stationName) ?></p>
        </div>

        <!-- Sculpted Borderless Transport -->
        <div class="transport-bar">
          <div class="play-halo-wrap">
            <button
              type="button"
              class="hero-play-btn"
              id="play-btn"
              aria-label="Play stream"
              aria-pressed="false"
            >
              <svg class="play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.2v13.6a.8.8 0 0 0 1.25.67l10.5-6.8a.8.8 0 0 0 0-1.34L9.25 4.53A.8.8 0 0 0 8 5.2Z" fill="currentColor"/></svg>
              <svg class="pause-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="5" width="4" height="14" rx="1.4" fill="currentColor"/><rect x="13.5" y="5" width="4" height="14" rx="1.4" fill="currentColor"/></svg>
              <span class="spinner" aria-hidden="true"></span>
            </button>
          </div>

          <div class="transport-aux">
            <button
              type="button"
              class="tonal-icon-btn"
              id="sleep-open-btn"
              aria-label="Sleep timer"
              title="Sleep timer"
              <?= $showSleepTimer ? '' : ' hidden' ?>
            >
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="13" r="7.5" fill="none" stroke="currentColor" stroke-width="1.75"/><path d="M12 9v4l2.5 1.5M5 4.5 2.5 7M19 4.5 21.5 7M7.5 19.5 6 21M16.5 19.5 18 21" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>

            <div class="volume-cluster">
              <button
                type="button"
                class="tonal-icon-btn"
                id="mute-btn"
                aria-label="Mute audio"
                aria-pressed="false"
              >
                <svg class="vol-high-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h4l5-4v13l-5-4H4a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M16.5 8.8a4.5 4.5 0 0 1 0 6.4M19.2 6.2a8 8 0 0 1 0 11.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <svg class="vol-mute-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h4l5-4v13l-5-4H4a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m16.5 9.5 5 5m0-5-5 5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
              </button>
              <label for="volume-slider" class="visually-hidden">Volume</label>
              <input
                type="range"
                id="volume-slider"
                class="hairline-slider"
                min="0"
                max="100"
                step="1"
                value="85"
                aria-label="Volume"
              >
            </div>

<?php if (count($mounts) > 1): ?>
            <div class="mount-cluster">
              <label for="mount-select" class="visually-hidden">Stream quality</label>
              <select id="mount-select" class="ghost-select">
<?php foreach ($mounts as $idx => $mount):
    $mUrl = $safeUrl($mount['url'] ?? '');
    if ($mUrl === '') {
        continue;
    }
    $mName = (string) ($mount['name'] ?? ('Stream ' . ($idx + 1)));
    $mBitrate = isset($mount['bitrate']) && (int) $mount['bitrate'] > 0 ? (int) $mount['bitrate'] . ' kbps' : '';
    $mFormat = strtoupper(trim((string) ($mount['format'] ?? '')));
    $mParts = array_filter([$mName, trim($mFormat . ' ' . $mBitrate)]);
    $mSelected = !empty($mount['is_default']);
?>
                <option value="<?= $e($mUrl) ?>"<?= $mSelected ? ' selected' : '' ?>><?= $e(implode(' · ', $mParts)) ?></option>
<?php endforeach; ?>
              </select>
            </div>
<?php endif; ?>
          </div>
        </div>

        <p class="playback-feedback" id="playback-feedback" role="status" aria-live="polite"></p>

        <!-- Unboxed Recently Played Shelf w/ 4-Color Fluid Gemini Horizon Wave -->
        <aside class="history-shelf" id="history-panel" aria-labelledby="history-heading"<?= $showHistory ? '' : ' hidden' ?>>
          <div class="horizon-aura" aria-hidden="true">
            <canvas class="horizon-canvas" id="horizon-canvas" width="560" height="84"></canvas>
            <div class="horizon-seam"></div>
          </div>
          <div class="shelf-head">
            <h3 id="history-heading" class="shelf-eyebrow">Recently Played</h3>
            <button
              type="button"
              class="shelf-toggle"
              id="history-toggle-btn"
              aria-expanded="true"
              aria-controls="history-list"
            >Hide</button>
          </div>
          <ol class="history-list" id="history-list">
            <li class="history-empty">Waiting for recent tracks…</li>
          </ol>
        </aside>
      </section>
    </main>

    <!-- Quiet Footer -->
    <footer class="stage-footer">
<?php if (!empty($activeSocials)): ?>
      <nav aria-label="Station social links" class="social-nav">
        <ul class="social-list">
<?php foreach ($activeSocials as $key => $social): ?>
          <li>
            <a
              href="<?= $e($social['href']) ?>"
              class="social-icon-link"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="<?= $e($stationName . ' on ' . $social['label']) ?>"
              title="<?= $e($social['label']) ?>"
            ><?= $social['icon'] ?></a>
          </li>
<?php endforeach; ?>
        </ul>
      </nav>
<?php endif; ?>
      <p class="footer-copy" id="custom-footer"<?= $customFooter === '' ? ' hidden' : '' ?>><?= $e($customFooter) ?></p>
    </footer>
  </div>

  <!-- Sleep Timer Native Dialog -->
  <dialog id="sleep-dialog" class="modal-sheet" closedby="any" aria-labelledby="sleep-dialog-title">
    <div class="dialog-header">
      <h1 id="sleep-dialog-title" class="dialog-title">Sleep Timer</h1>
      <form method="dialog">
        <button type="submit" value="close" class="tonal-icon-btn is-compact" aria-label="Close sleep timer">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
        </button>
      </form>
    </div>
    <p class="dialog-copy">Gently fades audio out over 15 seconds and pauses playback.</p>
    <div class="sleep-options">
      <button type="button" class="sleep-preset-btn" data-sleep-minutes="15">15 min</button>
      <button type="button" class="sleep-preset-btn" data-sleep-minutes="30">30 min</button>
      <button type="button" class="sleep-preset-btn" data-sleep-minutes="45">45 min</button>
      <button type="button" class="sleep-preset-btn" data-sleep-minutes="60">60 min</button>
    </div>
    <div class="dialog-status" id="sleep-dialog-status" aria-live="polite">Timer is off.</div>
    <div class="dialog-actions">
      <button type="button" class="sheet-btn-secondary" id="sleep-cancel-btn" hidden>Cancel timer</button>
      <form method="dialog">
        <button type="submit" value="done" class="sheet-btn-primary" autofocus>Done</button>
      </form>
    </div>
  </dialog>

  <!-- Share & Embed Native Dialog -->
  <dialog id="share-dialog" class="modal-sheet" closedby="any" aria-labelledby="share-dialog-title">
    <div class="dialog-header">
      <h1 id="share-dialog-title" class="dialog-title">Share &amp; Embed</h1>
      <form method="dialog">
        <button type="submit" value="close" class="tonal-icon-btn is-compact" aria-label="Close share dialog">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
        </button>
      </form>
    </div>

    <div class="share-group">
      <label for="share-link-input" class="field-label">Direct Player Link</label>
      <div class="copy-row">
        <input type="text" id="share-link-input" class="sheet-input" readonly value="<?= $e($publicUrlSafe) ?>">
        <button type="button" class="sheet-btn-primary copy-btn" data-copy-target="share-link-input">Copy</button>
      </div>
    </div>

<?php if ($embedSnippet !== ''): ?>
    <div class="share-group">
      <label for="share-embed-input" class="field-label">Embed Code (<code>&lt;iframe&gt;</code>)</label>
      <textarea id="share-embed-input" class="sheet-textarea" rows="3" readonly><?= $e($embedSnippet) ?></textarea>
      <div class="copy-row-end">
        <button type="button" class="sheet-btn-secondary copy-btn" data-copy-target="share-embed-input">Copy Embed Code</button>
      </div>
    </div>
<?php endif; ?>

    <p class="copy-feedback" id="share-copy-feedback" role="status" aria-live="polite"></p>
  </dialog>

  <!-- iOS Safari Install Instructions Dialog -->
  <dialog id="ios-install-dialog" class="modal-sheet" closedby="any" aria-labelledby="ios-install-title">
    <div class="dialog-header">
      <h1 id="ios-install-title" class="dialog-title">Install <?= $e($pwaName) ?></h1>
      <form method="dialog">
        <button type="submit" value="close" class="tonal-icon-btn is-compact" aria-label="Close install instructions">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
        </button>
      </form>
    </div>
    <p class="dialog-copy">Add this station to your Home Screen for one-tap full-screen listening.</p>
    <ol class="ios-steps">
      <li>Tap the <strong>Share</strong> icon in Safari&rsquo;s toolbar.</li>
      <li>Choose <strong>Add to Home Screen</strong>, then tap <strong>Add</strong>.</li>
    </ol>
    <div class="dialog-actions">
      <form method="dialog">
        <button type="submit" value="done" class="sheet-btn-primary" autofocus>Got it</button>
      </form>
    </div>
  </dialog>

  <div class="visually-hidden" id="sr-announcer" role="status" aria-live="polite" aria-atomic="true"></div>
  <audio id="radio-audio" preload="none" crossorigin="anonymous"></audio>
  <script src="<?= $e($assetsBaseSafe . '/player.js' . $assetVer('player.js')) ?>" defer></script>
</body>
</html>
