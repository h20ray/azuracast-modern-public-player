<?php
declare(strict_types=1);

/**
 * Modern Public Player — Admin Customizer Studio (v2.0.0 Matte Obsidian Edition)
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

$selectedId = (int) ($selectedStation['id'] ?? 0);
$selectedName = (string) ($selectedStation['name'] ?? ($branding['station_name'] ?? 'Station'));
$selectedShort = (string) ($selectedStation['short_name'] ?? ($branding['short_name'] ?? ''));
$selectedIsPublic = (bool) ($selectedStation['is_public'] ?? true);

$tagline = (string) ($branding['tagline'] ?? '');
$logoUrl = $safeUrl($branding['logo_url'] ?? '');
$logoFile = (string) ($branding['logo_file'] ?? '');
$customFooter = (string) ($branding['custom_footer'] ?? '');

$rawAccent = (string) ($branding['accent_color'] ?? '#e8a849');
$accentColor = preg_match('/^#[0-9a-fA-F]{6}$/', $rawAccent) === 1 ? strtolower($rawAccent) : '#e8a849';

$rawTheme = (string) ($branding['theme'] ?? 'dark');
$theme = in_array($rawTheme, ['dark', 'light', 'auto'], true) ? $rawTheme : 'dark';

$showVisualizer = (bool) ($branding['show_visualizer'] ?? true);
$showHistory = (bool) ($branding['show_history'] ?? true);
$showListeners = (bool) ($branding['show_listeners'] ?? true);
$showSleepTimer = (bool) ($branding['show_sleep_timer'] ?? true);

$accentPresets = [
    ['hex' => '#e8a849', 'name' => 'Warm Amber'],
    ['hex' => '#e56b55', 'name' => 'Studio Coral'],
    ['hex' => '#5ea88a', 'name' => 'Sage'],
    ['hex' => '#5c9ce6', 'name' => 'Sky'],
    ['hex' => '#d9729a', 'name' => 'Rose'],
    ['hex' => '#9ca3af', 'name' => 'Slate'],
];

$socials = is_array($branding['socials'] ?? null) ? $branding['socials'] : [];
$socialFields = [
    'instagram' => [
        'label' => 'Instagram',
        'placeholder' => 'https://instagram.com/station',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="17.5" cy="6.5" r="1.1" fill="currentColor"/></svg>',
    ],
    'tiktok' => [
        'label' => 'TikTok',
        'placeholder' => 'https://tiktok.com/@station',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 3v11.1a3.6 3.6 0 1 1-2.6-3.46V7.7a6.4 6.4 0 1 0 5.4 6.32V8.9a7.7 7.7 0 0 0 4.2 1.25V7.35A4.9 4.9 0 0 1 17.3 3h-2.8Z" fill="currentColor"/></svg>',
    ],
    'whatsapp' => [
        'label' => 'WhatsApp',
        'placeholder' => 'https://wa.me/6281234567890',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>',
    ],
    'youtube' => [
        'label' => 'YouTube',
        'placeholder' => 'https://youtube.com/@station',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5.5" width="19" height="13" rx="4" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M10.2 9.4v5.2l4.8-2.6-4.8-2.6Z" fill="currentColor"/></svg>',
    ],
    'x' => [
        'label' => 'X',
        'placeholder' => 'https://x.com/station',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.2 3h2.9l-6.3 7.2L22 21h-5.8l-4.5-6-5.2 6H3.6l6.7-7.7L3.3 3h5.9l4.1 5.4L18.2 3Zm-1 16.3h1.6L8.2 4.6H6.5l10.7 14.7Z" fill="currentColor"/></svg>',
    ],
    'website' => [
        'label' => 'Website',
        'placeholder' => 'https://station.com',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M3 12h18M12 3a13.5 13.5 0 0 1 0 18M12 3a13.5 13.5 0 0 0 0 18" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>',
    ],
];

$saveUrl = $safeUrl($urls['save'] ?? '#');
$uploadLogoUrl = $safeUrl($urls['upload_logo'] ?? '#');
$deleteLogoUrl = $safeUrl($urls['delete_logo'] ?? '#');
$uploadPwaIconUrl = $safeUrl($urls['upload_pwa_icon'] ?? '#');
$deletePwaIconUrl = $safeUrl($urls['delete_pwa_icon'] ?? '#');
$pwaEnabled = (bool) ($branding['pwa_enabled'] ?? true);
$pwaName = (string) ($branding['pwa_name'] ?? '');
$pwaShortName = (string) ($branding['pwa_short_name'] ?? '');
$rawPwaTheme = (string) ($branding['pwa_theme_color'] ?? '#0b0c10');
$pwaThemeColor = preg_match('/^#[0-9a-fA-F]{6}$/', $rawPwaTheme) === 1 ? strtolower($rawPwaTheme) : '#0b0c10';
$rawPwaBg = (string) ($branding['pwa_bg_color'] ?? '#0b0c10');
$pwaBgColor = preg_match('/^#[0-9a-fA-F]{6}$/', $rawPwaBg) === 1 ? strtolower($rawPwaBg) : '#0b0c10';
$pwaIconFile = (string) ($branding['pwa_icon_file'] ?? '');
$pwaIconUrl = $safeUrl($urls['pwa_icon_192'] ?? ($branding['pwa_icon_url'] ?? ''));
$resetUrl = $safeUrl($urls['reset'] ?? '#');
$playerUrl = $safeUrl($urls['player'] ?? '#');
$playerPreviewUrl = $playerUrl === '#'
    ? '#'
    : (str_contains($playerUrl, '?') ? $playerUrl . '&preview=1' : $playerUrl . '?preview=1');
$embedUrl = $safeUrl($urls['embed'] ?? '#');
$dashboardUrl = $safeUrl($urls['dashboard'] ?? '/');
$switchBase = $safeUrl($urls['switch_base'] ?? '/play-admin/') ?: '/play-admin/';
$assetsBaseSafe = rtrim($safeUrl($assetsBase ?? '/play-assets') ?: '/play-assets', '/');
$assetVer = static function (string $file): string {
    $path = dirname(__DIR__) . '/assets/' . $file;
    $mtime = is_file($path) ? @filemtime($path) : false;
    return $mtime !== false ? ('?v=' . $mtime) : '';
};
$csrf = (string) ($csrfToken ?? '');

$flashType = is_array($flash) ? ((string) ($flash['type'] ?? 'success')) : '';
$flashMessage = is_array($flash) ? ((string) ($flash['message'] ?? '')) : '';

$initials = '';
foreach (preg_split('/\s+/u', trim($selectedName)) ?: [] as $w) {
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
?>
<!doctype html>
<html lang="en" style="--accent: <?= $e($accentColor) ?>;">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="dark">
  <link rel="icon" type="image/svg+xml" href="<?= $e('data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="#0c0d10"/><circle cx="32" cy="32" r="10" fill="#e8a849"/></svg>')) ?>">
  <title>Player Studio — <?= $e($selectedName) ?></title>
  <link rel="stylesheet" href="<?= $e($assetsBaseSafe . '/admin.css' . $assetVer('admin.css')) ?>">
</head>
<body>
  <a href="#customizer-main" class="skip-link visually-hidden">Skip to studio</a>

  <!-- Matte Obsidian Top Bar -->
  <header class="studio-topbar">
    <div class="topbar-left">
      <div class="studio-mark" aria-hidden="true">
        <span class="mark-dot"></span>
      </div>
      <h1 class="studio-title">Player Studio</h1>
      <span class="topbar-sep" aria-hidden="true">/</span>
<?php if (count($stations) > 0): ?>
      <div class="switcher-wrap">
        <label for="station-switcher" class="visually-hidden">Select station</label>
        <select id="station-switcher" class="station-pill-select" data-switch-base="<?= $e($switchBase) ?>">
<?php foreach ($stations as $st):
    $stId = (int) ($st['id'] ?? 0);
    $stShort = (string) ($st['short_name'] ?? $stId);
    $stName = (string) ($st['name'] ?? $stShort);
    $stSelected = $stId === $selectedId || ($selectedShort !== '' && $stShort === $selectedShort);
?>
          <option value="<?= $e($stShort) ?>"<?= $stSelected ? ' selected' : '' ?>><?= $e($stName) ?></option>
<?php endforeach; ?>
        </select>
      </div>
<?php else: ?>
      <span class="topbar-station"><?= $e($selectedName) ?></span>
<?php endif; ?>
      <span class="status-tag<?= $selectedIsPublic ? ' is-live' : ' is-warn' ?>">
        <span class="tag-dot" aria-hidden="true"></span>
        <?= $selectedIsPublic ? 'Public' : 'Private' ?>
      </span>
      <span class="unsaved-dot" id="unsaved-pill" hidden>Unsaved changes</span>
    </div>

    <div class="topbar-right">
      <a href="<?= $e($dashboardUrl) ?>" class="nav-btn">AzuraCast Dashboard</a>
      <a href="<?= $e($playerUrl) ?>" target="_blank" rel="noopener noreferrer" class="nav-btn is-accent">
        Open Live Player
        <svg viewBox="0 0 24 24" class="icon-14" aria-hidden="true"><path d="M14 5h5v5M19 5l-8.5 8.5M18 13.5V18a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
    </div>
  </header>

  <main id="customizer-main" class="studio-workspace">
    <!-- Left Inspector Panel -->
    <aside class="inspector-pane" aria-label="Station branding and settings">
<?php if ($flashMessage !== ''): ?>
      <div class="flash-toast <?= $flashType === 'error' ? 'is-error' : 'is-success' ?>" role="alert" aria-live="polite">
        <span class="toast-dot" aria-hidden="true"></span>
        <span><?= $e($flashMessage) ?></span>
      </div>
<?php endif; ?>

      <!-- Identity & Logo Dropzone -->
      <section class="inspector-section" aria-labelledby="sec-logo">
        <div class="section-head">
          <h2 id="sec-logo" class="section-label">Station Logo</h2>
          <span class="section-meta">PNG, JPG, WebP, SVG · 2 MB</span>
        </div>

        <div class="logo-dropzone" id="logo-dropzone">
          <div class="logo-thumb">
<?php if ($logoUrl !== ''): ?>
            <img src="<?= $e($logoUrl) ?>" alt="Current station logo" class="logo-thumb-img" id="logo-preview-img" width="56" height="56">
            <span class="logo-monogram" id="logo-monogram" hidden aria-hidden="true"><?= $e($initials) ?></span>
<?php else: ?>
            <img src="" alt="" class="logo-thumb-img" id="logo-preview-img" width="56" height="56" hidden>
            <span class="logo-monogram" id="logo-monogram" aria-hidden="true"><?= $e($initials) ?></span>
<?php endif; ?>
          </div>

          <div class="logo-controls">
            <form method="post" action="<?= $e($uploadLogoUrl) ?>" enctype="multipart/form-data" class="upload-form" id="logo-upload-form">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <input
                type="file"
                id="logo-file-input"
                name="logo"
                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                class="visually-hidden"
              >
              <span class="dropzone-caption" id="logo-file-name">Drop or browse — saves automatically</span>
              <div class="upload-actions">
                <label for="logo-file-input" class="btn-tonal browse-btn">Browse…</label>
                <button type="submit" class="btn-tonal is-primary-tonal" id="logo-upload-submit">Upload</button>
              </div>
              <p class="field-error" id="logo-file-error" role="alert" hidden></p>
            </form>

<?php if ($logoFile !== ''): ?>
            <form method="post" action="<?= $e($deleteLogoUrl) ?>" class="remove-logo-form">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <span class="file-name"><?= $e($logoFile) ?></span>
              <button type="submit" class="link-danger">Remove logo</button>
            </form>
<?php endif; ?>
          </div>
        </div>
      </section>

      <!-- Installable App (PWA) Icon Upload -->
      <section class="inspector-section" aria-labelledby="sec-pwa-icon">
        <div class="section-head">
          <h2 id="sec-pwa-icon" class="section-label">App Icon (PWA)</h2>
          <span class="section-meta">Square PNG, JPG, WebP, SVG · 2 MB</span>
        </div>

        <div class="logo-dropzone" id="pwa-icon-dropzone">
          <div class="logo-thumb pwa-icon-thumb">
<?php if ($pwaIconUrl !== ''): ?>
            <img src="<?= $e($pwaIconUrl) ?>" alt="App icon preview" class="logo-thumb-img" id="pwa-icon-preview-img" width="56" height="56">
            <span class="logo-monogram" id="pwa-icon-monogram" hidden aria-hidden="true"><?= $e($initials) ?></span>
<?php else: ?>
            <img src="" alt="" class="logo-thumb-img" id="pwa-icon-preview-img" width="56" height="56" hidden>
            <span class="logo-monogram" id="pwa-icon-monogram" aria-hidden="true"><?= $e($initials) ?></span>
<?php endif; ?>
          </div>

          <div class="logo-controls">
            <form method="post" action="<?= $e($uploadPwaIconUrl) ?>" enctype="multipart/form-data" class="upload-form" id="pwa-icon-upload-form">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <input
                type="file"
                id="pwa-icon-input"
                name="pwa_icon"
                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                class="visually-hidden"
              >
              <span class="dropzone-caption" id="pwa-icon-file-name">Drop or browse — auto-resizes to 192 &amp; 512px</span>
              <div class="upload-actions">
                <label for="pwa-icon-input" class="btn-tonal browse-btn">Browse…</label>
                <button type="submit" class="btn-tonal is-primary-tonal" id="pwa-icon-upload-submit">Upload</button>
              </div>
              <p class="field-error" id="pwa-icon-error" role="alert" hidden></p>
            </form>

<?php if ($pwaIconFile !== ''): ?>
            <form method="post" action="<?= $e($deletePwaIconUrl) ?>" class="remove-logo-form">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <span class="file-name"><?= $e($pwaIconFile) ?></span>
              <button type="submit" class="link-danger">Remove icon</button>
            </form>
<?php endif; ?>
          </div>
        </div>
      </section>

      <!-- Main Settings Form -->
      <form method="post" action="<?= $e($saveUrl) ?>" class="settings-form" id="settings-form">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">

        <!-- Appearance -->
        <section class="inspector-section" aria-labelledby="sec-appearance">
          <h2 id="sec-appearance" class="section-label">Appearance</h2>

          <div class="field">
            <label for="field-tagline" class="field-label">Tagline</label>
            <input
              type="text"
              id="field-tagline"
              name="tagline"
              class="input-tonal"
              maxlength="160"
              value="<?= $e($tagline) ?>"
              placeholder="Curated sounds, broadcasting 24/7"
            >
          </div>

          <div class="field">
            <span class="field-label" id="accent-label">Accent Color</span>
            <div class="swatch-row" role="group" aria-labelledby="accent-label">
<?php foreach ($accentPresets as $preset):
    $isMatch = $accentColor === $preset['hex'];
?>
              <button
                type="button"
                class="accent-swatch<?= $isMatch ? ' is-selected' : '' ?>"
                data-swatch-hex="<?= $e($preset['hex']) ?>"
                aria-label="<?= $e($preset['name'] . ' (' . $preset['hex'] . ')') ?>"
                aria-pressed="<?= $isMatch ? 'true' : 'false' ?>"
                title="<?= $e($preset['name']) ?>"
                style="--swatch: <?= $e($preset['hex']) ?>;"
              ></button>
<?php endforeach; ?>
              <div class="hex-combo">
                <input
                  type="color"
                  id="field-accent-picker"
                  value="<?= $e($accentColor) ?>"
                  class="color-well"
                  aria-label="Custom accent color picker"
                >
                <input
                  type="text"
                  id="field-accent-hex"
                  name="accent_color"
                  class="input-tonal mono-sm hex-field"
                  value="<?= $e($accentColor) ?>"
                  pattern="^#[0-9a-fA-F]{6}$"
                  maxlength="7"
                  required
                  aria-label="Accent hex code"
                >
              </div>
            </div>
          </div>

          <div class="field">
            <span class="field-label" id="theme-label">Color Theme</span>
            <div class="segmented-control" role="radiogroup" aria-labelledby="theme-label">
              <label class="seg-option">
                <input type="radio" name="theme" value="dark" class="visually-hidden"<?= $theme === 'dark' ? ' checked' : '' ?>>
                <span>Dark</span>
              </label>
              <label class="seg-option">
                <input type="radio" name="theme" value="light" class="visually-hidden"<?= $theme === 'light' ? ' checked' : '' ?>>
                <span>Light</span>
              </label>
              <label class="seg-option">
                <input type="radio" name="theme" value="auto" class="visually-hidden"<?= $theme === 'auto' ? ' checked' : '' ?>>
                <span>Auto</span>
              </label>
            </div>
          </div>

          <div class="field">
            <label for="field-logo-url" class="field-label">Logo URL Override <span class="opt-hint">Optional</span></label>
            <input
              type="text"
              inputmode="url"
              id="field-logo-url"
              name="logo_url"
              class="input-tonal mono-sm"
              value="<?= $e($logoUrl) ?>"
              placeholder="https://example.com/logo.png or /play-uploads/logos/..."
            >
          </div>

          <div class="field">
            <label for="field-footer" class="field-label">Footer Attribution</label>
            <input
              type="text"
              id="field-footer"
              name="custom_footer"
              class="input-tonal"
              maxlength="240"
              value="<?= $e($customFooter) ?>"
              placeholder="© 2026 Station Network"
            >
          </div>
        </section>

        <!-- Features -->
        <section class="inspector-section" aria-labelledby="sec-features">
          <h2 id="sec-features" class="section-label">Modules</h2>
          <div class="switch-group">
            <label class="switch-row" for="toggle-visualizer">
              <span class="switch-text">
                <strong>Ambient Audio Aura</strong>
                <small>Luminous album-art &amp; play halo reactive to audio</small>
              </span>
              <input type="checkbox" id="toggle-visualizer" name="show_visualizer" value="1" role="switch" class="studio-switch"<?= $showVisualizer ? ' checked' : '' ?>>
            </label>

            <label class="switch-row" for="toggle-history">
              <span class="switch-text">
                <strong>Recently Played</strong>
                <small>Track history shelf with timestamps</small>
              </span>
              <input type="checkbox" id="toggle-history" name="show_history" value="1" role="switch" class="studio-switch"<?= $showHistory ? ' checked' : '' ?>>
            </label>

            <label class="switch-row" for="toggle-listeners">
              <span class="switch-text">
                <strong>Listener Count</strong>
                <small>Live tuned-in figure beside ON AIR</small>
              </span>
              <input type="checkbox" id="toggle-listeners" name="show_listeners" value="1" role="switch" class="studio-switch"<?= $showListeners ? ' checked' : '' ?>>
            </label>

            <label class="switch-row" for="toggle-sleep">
              <span class="switch-text">
                <strong>Sleep Timer</strong>
                <small>Countdown presets with 15s fade-out</small>
              </span>
              <input type="checkbox" id="toggle-sleep" name="show_sleep_timer" value="1" role="switch" class="studio-switch"<?= $showSleepTimer ? ' checked' : '' ?>>
            </label>
          </div>
        </section>

        <!-- Socials -->
        <section class="inspector-section" aria-labelledby="sec-socials">
          <div class="section-head">
            <h2 id="sec-socials" class="section-label">Social Links</h2>
            <span class="section-meta">Blank links stay hidden</span>
          </div>
          <div class="social-inputs">
<?php foreach ($socialFields as $key => $meta): ?>
            <div class="icon-input-wrap">
              <span class="input-icon" aria-hidden="true"><?= $meta['icon'] ?></span>
              <label for="social-<?= $e($key) ?>" class="visually-hidden"><?= $e($meta['label']) ?> URL</label>
              <input
                type="url"
                id="social-<?= $e($key) ?>"
                name="socials[<?= $e($key) ?>]"
                class="input-tonal has-icon"
                value="<?= $e($safeUrl($socials[$key] ?? '')) ?>"
                placeholder="<?= $e($meta['placeholder']) ?>"
              >
            </div>
<?php endforeach; ?>
          </div>
        </section>

        <!-- Installable App (PWA) Settings -->
        <section class="inspector-section" aria-labelledby="sec-pwa">
          <h2 id="sec-pwa" class="section-label">App / PWA</h2>
          <label class="switch-row" for="toggle-pwa">
            <span class="switch-text">
              <strong>Enable Installable App (PWA)</strong>
              <small>Home Screen manifest &amp; offline shell</small>
            </span>
            <input type="checkbox" id="toggle-pwa" name="pwa_enabled" value="1" role="switch" class="studio-switch"<?= $pwaEnabled ? ' checked' : '' ?>>
          </label>

          <div class="pwa-grid-2">
            <div class="field">
              <label for="field-pwa-name" class="field-label">App Name</label>
              <input type="text" id="field-pwa-name" name="pwa_name" class="input-tonal" maxlength="60" value="<?= $e($pwaName) ?>" placeholder="<?= $e($selectedName) ?>">
            </div>
            <div class="field">
              <label for="field-pwa-short" class="field-label">Short Name <span class="opt-hint">≤12 chars</span></label>
              <input type="text" id="field-pwa-short" name="pwa_short_name" class="input-tonal" maxlength="12" value="<?= $e($pwaShortName) ?>" placeholder="<?= $e(substr($selectedName, 0, 12)) ?>">
            </div>
          </div>

          <div class="pwa-grid-2">
            <div class="field">
              <label for="field-pwa-theme-hex" class="field-label">Theme Color</label>
              <div class="hex-combo is-inline">
                <input type="color" id="field-pwa-theme-picker" value="<?= $e($pwaThemeColor) ?>" class="color-well" aria-label="Pick PWA theme color">
                <input type="text" id="field-pwa-theme-hex" name="pwa_theme_color" class="input-tonal mono-sm hex-field" value="<?= $e($pwaThemeColor) ?>" pattern="^#[0-9a-fA-F]{6}$" maxlength="7">
              </div>
            </div>
            <div class="field">
              <label for="field-pwa-bg-hex" class="field-label">Splash Background</label>
              <div class="hex-combo is-inline">
                <input type="color" id="field-pwa-bg-picker" value="<?= $e($pwaBgColor) ?>" class="color-well" aria-label="Pick PWA splash background color">
                <input type="text" id="field-pwa-bg-hex" name="pwa_bg_color" class="input-tonal mono-sm hex-field" value="<?= $e($pwaBgColor) ?>" pattern="^#[0-9a-fA-F]{6}$" maxlength="7">
              </div>
            </div>
          </div>
        </section>

        <!-- Sticky Bottom Save Bar -->
        <div class="save-bar">
          <button type="button" class="link-danger" id="open-reset-btn">Reset to Default</button>
          <button type="submit" class="btn-save">Save Changes</button>
        </div>
      </form>
    </aside>

    <!-- Right Stage: Floating Device-Framed Live Preview -->
    <section class="preview-stage" aria-label="Live player preview and embed snippet">
      <div class="stage-toolbar">
        <div class="device-tabs" role="tablist" aria-label="Preview viewport">
          <button
            type="button"
            role="tab"
            id="tab-desktop"
            class="device-tab is-active"
            aria-selected="true"
            aria-controls="preview-frame-shell"
            data-preview-mode="desktop"
            data-preview-src="<?= $e($playerPreviewUrl) ?>"
          >Desktop</button>
          <button
            type="button"
            role="tab"
            id="tab-mobile"
            class="device-tab"
            aria-selected="false"
            aria-controls="preview-frame-shell"
            tabindex="-1"
            data-preview-mode="mobile"
            data-preview-src="<?= $e($playerPreviewUrl) ?>"
          >Mobile</button>
          <button
            type="button"
            role="tab"
            id="tab-embed"
            class="device-tab"
            aria-selected="false"
            aria-controls="preview-frame-shell"
            tabindex="-1"
            data-preview-mode="embed"
            data-preview-src="<?= $e($embedUrl) ?>"
          >Embed</button>
        </div>

        <button type="button" class="btn-quiet" id="reload-preview-btn" aria-label="Reload live preview">
          <svg viewBox="0 0 24 24" class="icon-14" aria-hidden="true"><path d="M20 11a8 8 0 1 0 2 5.3M20 4v7h-7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          Refresh
        </button>
      </div>

      <div class="preview-canvas">
        <div class="device-frame is-desktop" id="preview-frame-shell" role="tabpanel" aria-labelledby="tab-desktop">
          <div class="phone-notch" aria-hidden="true"></div>
          <iframe
            id="live-preview-iframe"
            src="<?= $e($playerPreviewUrl) ?>"
            title="Live preview of <?= $e($selectedName) ?> player"
            class="preview-iframe"
            allow="autoplay; encrypted-media"
          ></iframe>
        </div>
      </div>

      <!-- Compact Share & Embed Tray -->
      <div class="embed-tray">
        <div class="tray-row-2col">
          <div class="tray-field">
            <label for="copy-player-url" class="tray-label">Player</label>
            <input type="text" id="copy-player-url" class="tray-input mono-sm" readonly value="<?= $e($playerUrl) ?>">
            <button type="button" class="btn-tonal-xs copy-btn" data-copy-target="copy-player-url">Copy</button>
          </div>
          <div class="tray-field">
            <label for="copy-embed-url" class="tray-label">Embed</label>
            <input type="text" id="copy-embed-url" class="tray-input mono-sm" readonly value="<?= $e($embedUrl) ?>">
            <button type="button" class="btn-tonal-xs copy-btn" data-copy-target="copy-embed-url">Copy</button>
          </div>
        </div>
        <div class="tray-field">
          <label for="copy-embed-snippet" class="tray-label">Iframe</label>
          <input type="text" id="copy-embed-snippet" class="tray-input mono-sm" readonly value="<?= $e($embedSnippet) ?>">
          <button type="button" class="btn-tonal-xs copy-btn" data-copy-target="copy-embed-snippet">Copy</button>
        </div>
        <p class="copy-feedback" id="admin-copy-feedback" role="status" aria-live="polite" hidden></p>
      </div>
    </section>
  </main>

  <!-- Native Reset Confirmation Dialog -->
  <dialog id="reset-dialog" class="studio-dialog" closedby="any" aria-labelledby="reset-dialog-title">
    <h1 id="reset-dialog-title" class="dialog-title">Reset Station Customization?</h1>
    <p class="dialog-copy">
      This will restore <strong><?= $e($selectedName) ?></strong> back to the default accent color, theme, toggles, socials, and footer, including removing any uploaded logo.
    </p>
    <div class="dialog-actions">
      <form method="dialog">
        <button type="submit" value="cancel" class="btn-tonal" autofocus>Cancel</button>
      </form>
      <form method="post" action="<?= $e($resetUrl) ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <button type="submit" class="btn-danger-solid">Reset to Default</button>
      </form>
    </div>
  </dialog>

  <script src="<?= $e($assetsBaseSafe . '/admin.js' . $assetVer('admin.js')) ?>" defer></script>
</body>
</html>
