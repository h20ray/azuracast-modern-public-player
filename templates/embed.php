<?php
declare(strict_types=1);

/**
 * Modern Public Player — Compact Embed Widget Template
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
$logoUrl = $safeUrl($branding['logo_url'] ?? '');

$rawAccent = (string) ($branding['accent_color'] ?? '#6366f1');
$accentColor = preg_match('/^#[0-9a-fA-F]{6}$/', $rawAccent) === 1 ? strtolower($rawAccent) : '#6366f1';

$rawTheme = (string) ($branding['theme'] ?? 'dark');
$theme = in_array($rawTheme, ['dark', 'light', 'auto'], true) ? $rawTheme : 'dark';

$showVisualizer = (bool) ($branding['show_visualizer'] ?? true);
$showListeners = (bool) ($branding['show_listeners'] ?? true);

$defaultArtUrl = $safeUrl($station['default_art_url'] ?? '');
$publicUrlSafe = $safeUrl($station['public_url'] ?? '') ?: $safeUrl($pageUrl ?? '');
$assetsBaseSafe = rtrim($safeUrl($assetsBase ?? '/play-assets') ?: '/play-assets', '/');
$themeMetaContent = $theme === 'light' ? 'light' : ($theme === 'dark' ? 'dark' : 'light dark');
?>
<!doctype html>
<html lang="en" data-theme="<?= $e($theme) ?>" data-mode="embed" style="--accent: <?= $e($accentColor) ?>;">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="<?= $e($themeMetaContent) ?>">
  <title><?= $e($pageTitle ?? ($stationName . ' — Embed Player')) ?></title>
  <link rel="stylesheet" href="<?= $e($assetsBaseSafe . '/player.css') ?>">
  <script type="application/json" id="player-bootstrap"><?= $bootstrapJson ?></script>
</head>
<body class="embed-body">
  <main class="embed-card" aria-label="<?= $e($stationName) ?> live player">
    <div class="embed-bg" aria-hidden="true">
      <div class="ambient-layer is-active" id="ambient-layer-a"<?php if ($defaultArtUrl !== ''): ?> style="background-image: url('<?= $e($defaultArtUrl) ?>');"<?php endif; ?>></div>
      <div class="ambient-layer" id="ambient-layer-b"></div>
      <div class="embed-scrim"></div>
    </div>

    <div class="embed-inner">
      <div class="embed-art-wrap">
        <img
          src="<?= $e($defaultArtUrl) ?>"
          alt="Album artwork"
          class="embed-art<?= $defaultArtUrl === '' ? ' is-empty' : '' ?>"
          id="track-art"
          width="88"
          height="88"
          decoding="async"
        >
        <div class="art-placeholder" id="art-placeholder" aria-hidden="true"<?= $defaultArtUrl !== '' ? ' hidden' : '' ?>>
          <svg viewBox="0 0 24 24"><path d="M9 18V6l11-2v12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><circle cx="6.5" cy="18" r="2.5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="17.5" cy="16" r="2.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
        </div>
      </div>

      <div class="embed-meta">
        <div class="embed-top-row">
<?php if ($logoUrl !== ''): ?>
          <img src="<?= $e($logoUrl) ?>" alt="" class="embed-station-logo" id="station-logo-img" width="18" height="18">
<?php endif; ?>
          <span class="embed-station-name" id="station-name"><?= $e($stationName) ?></span>
          <span class="status-pill is-compact is-loading" id="status-pill" aria-live="polite">
            <span class="status-dot" aria-hidden="true"></span>
            <span id="status-text">LIVE</span>
          </span>
          <span class="embed-listeners" id="listener-pill"<?= $showListeners ? '' : ' hidden' ?>>
            <span id="listener-count">—</span> listening
          </span>
        </div>

        <h1 class="embed-track-title" id="track-title">Connecting to stream…</h1>
        <p class="embed-track-artist" id="track-artist"><?= $e($stationName) ?></p>

        <div class="embed-viz-wrap" id="visualizer-wrap"<?= $showVisualizer ? '' : ' hidden' ?> aria-hidden="true">
          <canvas id="visualizer-canvas" class="embed-viz-canvas" width="240" height="20"></canvas>
        </div>
      </div>

      <div class="embed-controls">
        <button
          type="button"
          class="play-btn is-embed"
          id="play-btn"
          aria-label="Play stream"
          aria-pressed="false"
        >
          <svg class="play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.5 5.2v13.6a.8.8 0 0 0 1.2.7l11-6.8a.8.8 0 0 0 0-1.4l-11-6.8a.8.8 0 0 0-1.2.7Z" fill="currentColor"/></svg>
          <svg class="pause-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="5" width="4.2" height="14" rx="1.4" fill="currentColor"/><rect x="13.3" y="5" width="4.2" height="14" rx="1.4" fill="currentColor"/></svg>
          <span class="spinner" aria-hidden="true"></span>
        </button>

        <div class="embed-secondary-controls">
          <button
            type="button"
            class="icon-btn is-compact"
            id="mute-btn"
            aria-label="Mute audio"
            aria-pressed="false"
          >
            <svg class="vol-high-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h4l5-4v13l-5-4H4a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M16.5 8.8a4.5 4.5 0 0 1 0 6.4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <svg class="vol-mute-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h4l5-4v13l-5-4H4a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m16.5 9.5 5 5m0-5-5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          </button>

<?php if ($publicUrlSafe !== ''): ?>
          <a
            href="<?= $e($publicUrlSafe) ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="icon-btn is-compact"
            aria-label="Open full player"
            title="Open full player"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 5h5v5M19 5l-8.5 8.5M18 13.5V18a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </a>
<?php endif; ?>
        </div>
      </div>
    </div>

    <div class="visually-hidden" id="sr-announcer" role="status" aria-live="polite" aria-atomic="true"></div>
    <p class="visually-hidden" id="playback-feedback" role="status" aria-live="polite"></p>
  </main>

  <audio id="radio-audio" preload="none" crossorigin="anonymous"></audio>
  <script src="<?= $e($assetsBaseSafe . '/player.js') ?>" defer></script>
</body>
</html>
