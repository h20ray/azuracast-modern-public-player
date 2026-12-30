<?php
declare(strict_types=1);

/**
 * Modern Public Player — Compact Embed Widget Template (v2.0.0 Editorial Edition)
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
$logoUrl = $safeUrl($branding['logo_url'] ?? '');

$rawAccent = (string) ($branding['accent_color'] ?? '#e8a849');
$accentColor = preg_match('/^#[0-9a-fA-F]{6}$/', $rawAccent) === 1 ? strtolower($rawAccent) : '#e8a849';

$rawTheme = (string) ($branding['theme'] ?? 'dark');
$theme = in_array($rawTheme, ['dark', 'light', 'auto'], true) ? $rawTheme : 'dark';

$showVisualizer = (bool) ($branding['show_visualizer'] ?? true);
$showListeners = (bool) ($branding['show_listeners'] ?? true);

$defaultArtUrl = $safeUrl($station['default_art_url'] ?? '');
$publicUrlSafe = $safeUrl($station['public_url'] ?? '') ?: $safeUrl($pageUrl ?? '');
$assetsBaseSafe = rtrim($safeUrl($assetsBase ?? '/play-assets') ?: '/play-assets', '/');
$assetVer = static function (string $file): string {
    $path = dirname(__DIR__) . '/assets/' . $file;
    $mtime = is_file($path) ? @filemtime($path) : false;
    return $mtime !== false ? ('?v=' . $mtime) : '';
};
$initials = '';
foreach (preg_split('/\s+/u', trim($stationName)) ?: [] as $w) {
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
$faviconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="#111114"/><text x="32" y="40" text-anchor="middle" font-family="system-ui,-apple-system,sans-serif" font-size="24" font-weight="700" fill="#f4f3ef">' . htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</text><circle cx="49" cy="15" r="5" fill="' . $accentColor . '"/></svg>';
$faviconDataUri = 'data:image/svg+xml,' . rawurlencode($faviconSvg);
$themeMetaContent = $theme === 'light' ? 'light' : ($theme === 'dark' ? 'dark' : 'light dark');
?>
<!doctype html>
<html lang="en" data-theme="<?= $e($theme) ?>" data-mode="embed" data-aura="<?= $showVisualizer ? 'on' : 'off' ?>" style="--accent: <?= $e($accentColor) ?>;">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="<?= $e($themeMetaContent) ?>">
<?php if ($logoUrl !== ''): ?>
  <link rel="icon" href="<?= $e($logoUrl) ?>">
  <link rel="apple-touch-icon" href="<?= $e($logoUrl) ?>">
<?php else: ?>
  <link rel="icon" type="image/svg+xml" href="<?= $e($faviconDataUri) ?>">
<?php endif; ?>
  <title><?= $e($pageTitle ?? ($stationName . ' — Embed Player')) ?></title>
  <link rel="stylesheet" href="<?= $e($assetsBaseSafe . '/player.css' . $assetVer('player.css')) ?>">
  <script type="application/json" id="player-bootstrap"><?= $bootstrapJson ?></script>
</head>
<body class="embed-body">
  <main class="embed-card" aria-label="<?= $e($stationName) ?> live player">
    <div class="embed-bg" aria-hidden="true">
      <div class="ambient-layer is-active" id="ambient-layer-a"<?php if ($defaultArtUrl !== ''): ?> style="background-image: url('<?= $e($defaultArtUrl) ?>');"<?php endif; ?>></div>
      <div class="ambient-layer" id="ambient-layer-b"></div>
      <div class="embed-scrim"></div>
      <div class="ambient-grain"></div>
    </div>

    <div class="embed-inner">
      <div class="embed-art-stage">
        <div class="artwork-aura is-embed" id="artwork-aura" aria-hidden="true">
          <span class="aura-orb aura-orb-1"></span>
          <span class="aura-orb aura-orb-2"></span>
          <span class="aura-orb aura-orb-3"></span>
        </div>
        <div class="embed-art-wrap">
          <img
            src="<?= $e($defaultArtUrl) ?>"
            alt="Album artwork"
            class="embed-art<?= $defaultArtUrl === '' ? ' is-empty' : '' ?>"
            id="track-art"
            width="104"
            height="104"
            decoding="async"
          >
          <div class="art-placeholder" id="art-placeholder" aria-hidden="true"<?= $defaultArtUrl !== '' ? ' hidden' : '' ?>>
            <svg viewBox="0 0 24 24"><path d="M9 18V6l11-2v12" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="6.5" cy="18" r="2.5" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="17.5" cy="16" r="2.5" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
          </div>
        </div>
      </div>

      <div class="embed-meta">
        <div class="embed-top-row">
<?php if ($logoUrl !== ''): ?>
          <img src="<?= $e($logoUrl) ?>" alt="" class="embed-station-logo" id="station-logo-img" width="16" height="16">
<?php endif; ?>
          <span class="embed-station-name" id="station-name"><?= $e($stationName) ?></span>
          <span class="on-air-signal is-compact is-loading" id="status-pill" aria-live="polite">
            <span class="signal-dot" aria-hidden="true"></span>
            <span id="status-text">LIVE</span>
          </span>
          <span class="embed-listeners" id="listener-pill"<?= $showListeners ? '' : ' hidden' ?>>
            <span id="listener-count">—</span>
          </span>
        </div>

        <h1 class="embed-track-title" id="track-title">Connecting to stream…</h1>
        <p class="embed-track-artist" id="track-artist"><?= $e($stationName) ?></p>
      </div>

      <div class="embed-controls">
        <div class="play-halo-wrap is-embed">
          <button
            type="button"
            class="hero-play-btn is-embed"
            id="play-btn"
            aria-label="Play stream"
            aria-pressed="false"
          >
            <svg class="play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.2v13.6a.8.8 0 0 0 1.25.67l10.5-6.8a.8.8 0 0 0 0-1.34L9.25 4.53A.8.8 0 0 0 8 5.2Z" fill="currentColor"/></svg>
            <svg class="pause-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="5" width="4" height="14" rx="1.4" fill="currentColor"/><rect x="13.5" y="5" width="4" height="14" rx="1.4" fill="currentColor"/></svg>
            <span class="spinner" aria-hidden="true"></span>
          </button>
        </div>

        <div class="embed-aux">
          <button
            type="button"
            class="tonal-icon-btn is-compact"
            id="mute-btn"
            aria-label="Mute audio"
            aria-pressed="false"
          >
            <svg class="vol-high-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h4l5-4v13l-5-4H4a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><path d="M16.5 8.8a4.5 4.5 0 0 1 0 6.4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
            <svg class="vol-mute-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h4l5-4v13l-5-4H4a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><path d="m16.5 9.5 5 5m0-5-5 5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
          </button>

<?php if ($publicUrlSafe !== ''): ?>
          <a
            href="<?= $e($publicUrlSafe) ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="tonal-icon-btn is-compact"
            aria-label="Open full player"
            title="Open full player"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 5h5v5M19 5l-8.5 8.5M18 13.5V18a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </a>
<?php endif; ?>
        </div>
      </div>
    </div>

    <div class="horizon-aura is-embed" aria-hidden="true">
      <div class="horizon-bloom">
        <span class="horizon-lobe horizon-lobe-1"></span>
        <span class="horizon-lobe horizon-lobe-2"></span>
        <span class="horizon-bloom-core"></span>
      </div>
      <div class="horizon-seam"></div>
    </div>

    <div class="visually-hidden" id="sr-announcer" role="status" aria-live="polite" aria-atomic="true"></div>
    <p class="visually-hidden" id="playback-feedback" role="status" aria-live="polite"></p>
  </main>

  <audio id="radio-audio" preload="none" crossorigin="anonymous"></audio>
  <script src="<?= $e($assetsBaseSafe . '/player.js' . $assetVer('player.js')) ?>" defer></script>
</body>
</html>
