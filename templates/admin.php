<?php
declare(strict_types=1);

/**
 * Modern Public Player — Admin Customizer Studio Template
 *
 * Expected variables (via extract):
 * - array $stations
 * - array $selectedStation
 * - array $branding
 * - string $csrfToken
 * - ?array $flash
 * - array $urls
 * - string $assetsBase
 * - string $embedSnippet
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

$rawAccent = (string) ($branding['accent_color'] ?? '#6366f1');
$accentColor = preg_match('/^#[0-9a-fA-F]{6}$/', $rawAccent) === 1 ? strtolower($rawAccent) : '#6366f1';

$rawTheme = (string) ($branding['theme'] ?? 'dark');
$theme = in_array($rawTheme, ['dark', 'light', 'auto'], true) ? $rawTheme : 'dark';

$showVisualizer = (bool) ($branding['show_visualizer'] ?? true);
$showHistory = (bool) ($branding['show_history'] ?? true);
$showListeners = (bool) ($branding['show_listeners'] ?? true);
$showSleepTimer = (bool) ($branding['show_sleep_timer'] ?? true);

$socials = is_array($branding['socials'] ?? null) ? $branding['socials'] : [];
$socialFields = [
    'instagram' => ['label' => 'Instagram URL', 'placeholder' => 'https://instagram.com/yourstation'],
    'tiktok' => ['label' => 'TikTok URL', 'placeholder' => 'https://tiktok.com/@yourstation'],
    'whatsapp' => ['label' => 'WhatsApp URL', 'placeholder' => 'https://wa.me/6281234567890'],
    'youtube' => ['label' => 'YouTube URL', 'placeholder' => 'https://youtube.com/@yourstation'],
    'x' => ['label' => 'X (Twitter) URL', 'placeholder' => 'https://x.com/yourstation'],
    'website' => ['label' => 'Website URL', 'placeholder' => 'https://yourstation.com'],
];

$saveUrl = $safeUrl($urls['save'] ?? '#');
$uploadLogoUrl = $safeUrl($urls['upload_logo'] ?? '#');
$deleteLogoUrl = $safeUrl($urls['delete_logo'] ?? '#');
$resetUrl = $safeUrl($urls['reset'] ?? '#');
$playerUrl = $safeUrl($urls['player'] ?? '#');
$playerPreviewUrl = $playerUrl === '#'
    ? '#'
    : (str_contains($playerUrl, '?') ? $playerUrl . '&preview=1' : $playerUrl . '?preview=1');
$embedUrl = $safeUrl($urls['embed'] ?? '#');
$dashboardUrl = $safeUrl($urls['dashboard'] ?? '/');
$switchBase = $safeUrl($urls['switch_base'] ?? '/play-admin/') ?: '/play-admin/';
$assetsBaseSafe = rtrim($safeUrl($assetsBase ?? '/play-assets') ?: '/play-assets', '/');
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
  <meta name="color-scheme" content="light dark">
  <title>Modern Public Player — Customizer | <?= $e($selectedName) ?></title>
  <link rel="stylesheet" href="<?= $e($assetsBaseSafe . '/admin.css') ?>">
</head>
<body>
  <a href="#customizer-main" class="skip-link visually-hidden">Skip to customizer</a>

  <header class="studio-topbar">
    <div class="topbar-brand">
      <div class="topbar-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M9.8 8.6v6.8l5.8-3.4-5.8-3.4Z" fill="currentColor"/></svg>
      </div>
      <div>
        <h1 class="topbar-title">Modern Public Player — Customizer</h1>
        <p class="topbar-subtitle">
          <?= $e($selectedName) ?>
          <?php if ($selectedShort !== ''): ?><span class="mono-tag"><?= $e($selectedShort) ?></span><?php endif; ?>
          <?php if (!$selectedIsPublic): ?><span class="warn-tag">Public page disabled</span><?php endif; ?>
        </p>
      </div>
    </div>

    <div class="topbar-actions">
<?php if (count($stations) > 0): ?>
      <div class="switcher-group">
        <label for="station-switcher" class="visually-hidden">Select station</label>
        <select id="station-switcher" class="studio-select" data-switch-base="<?= $e($switchBase) ?>">
<?php foreach ($stations as $st):
    $stId = (int) ($st['id'] ?? 0);
    $stShort = (string) ($st['short_name'] ?? $stId);
    $stName = (string) ($st['name'] ?? $stShort);
    $stCustom = !empty($st['has_custom']) ? ' ★' : '';
    $stSelected = $stId === $selectedId || ($selectedShort !== '' && $stShort === $selectedShort);
?>
          <option value="<?= $e($stShort) ?>"<?= $stSelected ? ' selected' : '' ?>><?= $e($stName . $stCustom) ?></option>
<?php endforeach; ?>
        </select>
      </div>
<?php endif; ?>

      <a href="<?= $e($playerUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Open Full Player</a>
      <a href="<?= $e($dashboardUrl) ?>" class="btn btn-ghost btn-sm">AzuraCast Dashboard</a>
    </div>
  </header>

  <main id="customizer-main" class="studio-layout">
    <!-- Left Editor Panel -->
    <section class="editor-pane" aria-label="Station customization settings">
<?php if ($flashMessage !== ''): ?>
      <div class="flash-banner <?= $flashType === 'error' ? 'is-error' : 'is-success' ?>" role="alert" aria-live="polite">
        <span class="flash-dot" aria-hidden="true"></span>
        <span><?= $e($flashMessage) ?></span>
      </div>
<?php endif; ?>

      <!-- Logo Upload Card -->
      <div class="card">
        <div class="card-head">
          <h2 class="card-title">Station Logo</h2>
          <span class="card-hint">PNG, JPG, WebP, or SVG · Max 2 MB</span>
        </div>

        <div class="logo-manager">
          <div class="logo-preview-box">
<?php if ($logoUrl !== ''): ?>
            <img src="<?= $e($logoUrl) ?>" alt="Current station logo" class="logo-preview-img" id="logo-preview-img" width="72" height="72">
            <span class="logo-monogram" id="logo-monogram" hidden aria-hidden="true"><?= $e($initials) ?></span>
<?php else: ?>
            <img src="" alt="" class="logo-preview-img" id="logo-preview-img" width="72" height="72" hidden>
            <span class="logo-monogram" id="logo-monogram" aria-hidden="true"><?= $e($initials) ?></span>
<?php endif; ?>
          </div>

          <div class="logo-forms">
            <form method="post" action="<?= $e($uploadLogoUrl) ?>" enctype="multipart/form-data" class="upload-form" id="logo-upload-form">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <label for="logo-file-input" class="field-label">Upload logo file</label>
              <div class="upload-row">
                <input
                  type="file"
                  id="logo-file-input"
                  name="logo"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  class="file-input"
                  required
                >
                <button type="submit" class="btn btn-secondary btn-sm">Upload</button>
              </div>
              <p class="field-error" id="logo-file-error" role="alert" hidden></p>
            </form>

<?php if ($logoFile !== ''): ?>
            <form method="post" action="<?= $e($deleteLogoUrl) ?>" class="delete-logo-form">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <button type="submit" class="btn btn-danger-ghost btn-sm">Remove uploaded logo</button>
              <span class="file-chip"><?= $e($logoFile) ?></span>
            </form>
<?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Main Settings Form -->
      <form method="post" action="<?= $e($saveUrl) ?>" class="settings-form" id="settings-form">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">

        <div class="card">
          <div class="card-head">
            <h2 class="card-title">Branding &amp; Appearance</h2>
            <span class="unsaved-pill" id="unsaved-pill" hidden>Unsaved changes</span>
          </div>

          <div class="field">
            <label for="field-tagline" class="field-label">Tagline</label>
            <input
              type="text"
              id="field-tagline"
              name="tagline"
              class="field-input"
              maxlength="160"
              value="<?= $e($tagline) ?>"
              placeholder="e.g. Non-stop curated beats, 24/7"
            >
          </div>

          <div class="field">
            <label for="field-logo-url" class="field-label">External Logo URL <span class="opt-label">(optional override)</span></label>
            <input
              type="text"
              inputmode="url"
              id="field-logo-url"
              name="logo_url"
              class="field-input"
              value="<?= $e($logoUrl) ?>"
              placeholder="https://example.com/logo.png or /play-uploads/logos/..."
              aria-describedby="logo-url-hint"
            >
            <p class="field-hint" id="logo-url-hint">Leave as-is to keep your uploaded logo, or paste an HTTPS image URL.</p>
          </div>

          <div class="field-grid-2">
            <div class="field">
              <label for="field-accent-hex" class="field-label">Accent Color</label>
              <div class="color-pair">
                <input
                  type="color"
                  id="field-accent-picker"
                  value="<?= $e($accentColor) ?>"
                  class="color-picker"
                  aria-label="Pick accent color"
                >
                <input
                  type="text"
                  id="field-accent-hex"
                  name="accent_color"
                  class="field-input mono-input"
                  value="<?= $e($accentColor) ?>"
                  pattern="^#[0-9a-fA-F]{6}$"
                  maxlength="7"
                  required
                  placeholder="#6366f1"
                >
              </div>
            </div>

            <div class="field">
              <label for="field-theme" class="field-label">Default Theme</label>
              <select id="field-theme" name="theme" class="field-select">
                <option value="dark"<?= $theme === 'dark' ? ' selected' : '' ?>>Dark</option>
                <option value="light"<?= $theme === 'light' ? ' selected' : '' ?>>Light</option>
                <option value="auto"<?= $theme === 'auto' ? ' selected' : '' ?>>Auto (Follow System)</option>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="field-footer" class="field-label">Custom Footer Text</label>
            <input
              type="text"
              id="field-footer"
              name="custom_footer"
              class="field-input"
              maxlength="240"
              value="<?= $e($customFooter) ?>"
              placeholder="© 2026 Your Station Network"
            >
          </div>
        </div>

        <div class="card">
          <h2 class="card-title">Player Features</h2>
          <div class="toggles-grid">
            <label class="toggle-row" for="toggle-visualizer">
              <span class="toggle-copy">
                <strong>Audio Visualizer</strong>
                <small>Animated spectrum bars with safe CORS fallback</small>
              </span>
              <input type="checkbox" id="toggle-visualizer" name="show_visualizer" value="1" role="switch" class="toggle-input"<?= $showVisualizer ? ' checked' : '' ?>>
            </label>

            <label class="toggle-row" for="toggle-history">
              <span class="toggle-copy">
                <strong>Recently Played</strong>
                <small>Show song history sidebar with timestamps</small>
              </span>
              <input type="checkbox" id="toggle-history" name="show_history" value="1" role="switch" class="toggle-input"<?= $showHistory ? ' checked' : '' ?>>
            </label>

            <label class="toggle-row" for="toggle-listeners">
              <span class="toggle-copy">
                <strong>Listener Count</strong>
                <small>Display live listener badge in the header</small>
              </span>
              <input type="checkbox" id="toggle-listeners" name="show_listeners" value="1" role="switch" class="toggle-input"<?= $showListeners ? ' checked' : '' ?>>
            </label>

            <label class="toggle-row" for="toggle-sleep">
              <span class="toggle-copy">
                <strong>Sleep Timer</strong>
                <small>15 / 30 / 45 / 60 minute timer with smooth fade-out</small>
              </span>
              <input type="checkbox" id="toggle-sleep" name="show_sleep_timer" value="1" role="switch" class="toggle-input"<?= $showSleepTimer ? ' checked' : '' ?>>
            </label>
          </div>
        </div>

        <div class="card">
          <h2 class="card-title">Social Links</h2>
          <p class="card-hint">Empty fields are automatically hidden on the public player.</p>
          <div class="field-grid-2 socials-grid">
<?php foreach ($socialFields as $key => $meta): ?>
            <div class="field">
              <label for="social-<?= $e($key) ?>" class="field-label"><?= $e($meta['label']) ?></label>
              <input
                type="url"
                id="social-<?= $e($key) ?>"
                name="socials[<?= $e($key) ?>]"
                class="field-input"
                value="<?= $e($safeUrl($socials[$key] ?? '')) ?>"
                placeholder="<?= $e($meta['placeholder']) ?>"
              >
            </div>
<?php endforeach; ?>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Save Changes</button>
          <button type="button" class="btn btn-danger-ghost" id="open-reset-btn">Reset to Default</button>
        </div>
      </form>
    </section>

    <!-- Right Live Preview & Embed Pane -->
    <aside class="preview-pane" aria-label="Live player preview and embed code">
      <div class="card preview-card">
        <div class="preview-toolbar">
          <div class="preview-tabs" role="tablist" aria-label="Preview mode">
            <button
              type="button"
              role="tab"
              id="tab-full"
              class="preview-tab is-active"
              aria-selected="true"
              aria-controls="preview-frame-wrap"
              data-preview-mode="full"
              data-preview-src="<?= $e($playerPreviewUrl) ?>"
            >Full Page Preview</button>
            <button
              type="button"
              role="tab"
              id="tab-embed"
              class="preview-tab"
              aria-selected="false"
              aria-controls="preview-frame-wrap"
              tabindex="-1"
              data-preview-mode="embed"
              data-preview-src="<?= $e($embedUrl) ?>"
            >Embed Widget Preview</button>
          </div>
          <button type="button" class="btn btn-ghost btn-xs" id="reload-preview-btn" title="Reload preview iframe">Reload</button>
        </div>

        <div class="preview-frame-wrap is-full" id="preview-frame-wrap" role="tabpanel" aria-labelledby="tab-full">
          <iframe
            id="live-preview-iframe"
            src="<?= $e($playerPreviewUrl) ?>"
            title="Live preview of <?= $e($selectedName) ?> player"
            class="preview-iframe"
            allow="autoplay; encrypted-media"
          ></iframe>
        </div>
        <p class="preview-note">Color, theme, tagline, footer, and toggles update live in preview before you save.</p>
      </div>

      <div class="card share-card">
        <h2 class="card-title">Share &amp; Embed Code</h2>

        <div class="field">
          <label for="copy-player-url" class="field-label">Public Player URL</label>
          <div class="copy-row">
            <input type="text" id="copy-player-url" class="field-input mono-input" readonly value="<?= $e($playerUrl) ?>">
            <button type="button" class="btn btn-secondary btn-sm copy-btn" data-copy-target="copy-player-url">Copy</button>
          </div>
        </div>

        <div class="field">
          <label for="copy-embed-url" class="field-label">Embed Widget URL</label>
          <div class="copy-row">
            <input type="text" id="copy-embed-url" class="field-input mono-input" readonly value="<?= $e($embedUrl) ?>">
            <button type="button" class="btn btn-secondary btn-sm copy-btn" data-copy-target="copy-embed-url">Copy</button>
          </div>
        </div>

        <div class="field">
          <label for="copy-embed-snippet" class="field-label">Ready-to-paste <code>&lt;iframe&gt;</code> Snippet</label>
          <textarea id="copy-embed-snippet" class="field-textarea mono-input" rows="3" readonly><?= $e($embedSnippet) ?></textarea>
          <div class="copy-row-end">
            <button type="button" class="btn btn-primary btn-sm copy-btn" data-copy-target="copy-embed-snippet">Copy Snippet</button>
          </div>
        </div>

        <p class="copy-feedback" id="admin-copy-feedback" role="status" aria-live="polite"></p>
      </div>
    </aside>
  </main>

  <!-- Reset Confirmation Dialog -->
  <dialog id="reset-dialog" class="modal-dialog" closedby="any" aria-labelledby="reset-dialog-title">
    <div class="dialog-header">
      <h1 id="reset-dialog-title" class="dialog-title">Reset Station Customization?</h1>
    </div>
    <p class="dialog-copy">
      This will restore <strong><?= $e($selectedName) ?></strong> back to the default accent color, theme, toggles, socials, and footer, including removing any uploaded logo.
    </p>
    <div class="dialog-actions">
      <form method="dialog">
        <button type="submit" value="cancel" class="btn btn-secondary" autofocus>Cancel</button>
      </form>
      <form method="post" action="<?= $e($resetUrl) ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <button type="submit" class="btn btn-danger">Reset to Default</button>
      </form>
    </div>
  </dialog>

  <script src="<?= $e($assetsBaseSafe . '/admin.js') ?>" defer></script>
</body>
</html>
