# AzuraCast Modern Public Player

A zero-dependency, open-source plugin for **AzuraCast 0.24.x** that adds a borderless editorial public web player, an embeddable widget, automatic AzuraCast sidebar navigation, and a built-in authenticated **Admin Customizer Studio** — with no external CDN dependencies and no Composer rebuild required.

---

## Features

- **Elevated Editorial Design (v2.3.0)** — Apple Music / NTS Radio / Dieter Rams-inspired **borderless tonal surface hierarchy** (no harsh wireframe boxes), tight editorial display typography, warm studio amber default accent (`#e8a849`), and a crisp warm gallery **light mode** alongside dark and `auto` themes.
- **Ambient Artwork Mesh & Film Grain** — full-bleed multi-layer blurred album-art backdrop that smoothly cross-fades on track change, finished with an ultra-subtle film grain overlay to eliminate gradient banding.
- **Automatic AzuraCast Sidebar Integration** — hooks `App\Event\BuildView` to inject `panel-nav.js` (SPA-safe via `MutationObserver` and history hooks) so **Modern Player** (`/play/{station}`) and **Player Customizer** (`/play-admin/{id}`) appear right inside each station's **Public Pages** submenu and Station Overview card, plus a one-click **Modern Player** shortcut in the Admin/Dashboard sidebar.
- **Modern Public Player (`/play/{station}`)** — asymmetric broadcast stage with museum-framed hero artwork, subtle play/pause scale transition, sculpted borderless transport, and a rich native-feel mobile layout (`env(safe-area-inset-*)`, full action bar, and social links).
- **Compact Embed Widget (`/play/{station}/embed` or `?embed=1`)** — sleek horizontal borderless card ready for `<iframe>` embeds on websites, portals, and sidebars.
- **Built-in Admin Customizer Studio (`/play-admin`)** — matte obsidian split-pane studio protected by AzuraCast authentication (`administer settings` permission), featuring curated accent color swatches (plus synced hex/color picker), segmented `Dark / Light / Auto` theme control, drag-and-drop logo zone, and a floating **device-framed Live Preview** (`Desktop` / `Mobile` / `Embed`) with instant same-origin sync and one-click embed snippet copying.
- **Logo Upload & Branding** — instant auto-upload logo dropzone (`PNG`, `JPG`, `WEBP`, `SVG`, max 2 MB — drop or pick a file and it uploads immediately with live preview) or link an external logo URL, set taglines, accent color, theme, toggles, social links (`Instagram`, `TikTok`, `WhatsApp`, `YouTube`, `X`, `Website`), and custom footer text.
- **4-Color Fluid Gemini Horizon Wave & Luminous Play Halo** — 60fps `<canvas>` fluid light curtains in electric cyan, sapphire, violet, and your station's accent color driven by real 3-band Web Audio `AnalyserNode` FFT (zero vertical equalizer bars), paired with a luminous Play/Pause halo and hero ambient glow. Falls back smoothly to an organic multi-sine breathing glow when CORS restricts Web Audio, and honors `prefers-reduced-motion`.
- **Full Per-Station Installable PWA** — turn any station into a standalone installable web app with dynamic `/play/{station}/manifest.webmanifest`, scoped `/play/{station}/sw.js` (`Service-Worker-Allowed`), auto-generated or custom PHP `gd`-resized `/icon-192.png` and `/icon-512.png` icons, an iOS Add to Home Screen guide dialog, and per-station PWA settings in `/play-admin` (enable toggle, custom app name/short name, theme/background colors, and instant auto-upload PWA icon dropzone).
- **Sleep Timer with Fade-Out** — preset durations (`15`, `30`, `45`, `60` minutes) with live countdown and smooth volume fade-out before pausing.
- **Recently Played History** — quiet tonal shelf displaying recent tracks with square HD thumbnails, artist/title, and tabular relative timestamps.
- **Media Session API** — rich track metadata and play/pause controls on mobile lock screens, Bluetooth headsets, and CarPlay.
- **Multi-Mount Quality Selector** — lets listeners switch stream bitrates/formats when a station has multiple mounts.
- **Zero Composer Rebuild** — works with AzuraCast's default `COMPOSER_PLUGIN_MODE=false` via a lightweight `spl_autoload_register` loader in `services.php`.

> **Tip — Better HD Album Art:** For external relays, live DJ streams, or stations without embedded ID3 artwork, pair this plugin with [`h20ray/azuracast-albumart-itunes-deezer`](https://github.com/h20ray/azuracast-albumart-itunes-deezer) for automatic, zero-API-key HD cover art from iTunes and Deezer.

---

## Routes

| Route | Access | Purpose |
| :--- | :--- | :--- |
| `/play/{station}` | Public | Full modern public player page (accepts station shortcode or ID) |
| `/play/{station}/embed` | Public | Compact embeddable widget (also available via `/play/{station}?embed=1`) |
| `/play/{station}/manifest.webmanifest` | Public | Dynamic per-station PWA web app manifest (`404` when PWA is disabled) |
| `/play/{station}/sw.js` | Public | Scoped per-station service worker (`Service-Worker-Allowed: /play/{station}`) |
| `/play/{station}/icon-192.png` | Public | Station PWA icon `192×192` PNG (custom `gd`-resized or auto-generated) |
| `/play/{station}/icon-512.png` | Public | Station PWA icon `512×512` PNG (custom `gd`-resized or auto-generated) |
| `/play-assets/{file}` | Public | Allowlisted plugin CSS/JS static assets |
| `/play-uploads/logos/{file}` | Public | Uploaded station logo files (validated & sandboxed) |
| `/play-admin` | Authenticated | Admin Customizer Studio (`administer settings` permission) |
| `/play-admin/{station}` | Authenticated | Edit branding & preview for a specific station |

---

## 3-Step Docker Installation

Assumes a standard AzuraCast Docker deployment in `/var/azuracast` (adjust paths if your installation lives elsewhere).

### Step 1: Clone the repository

```bash
git clone https://github.com/h20ray/azuracast-modern-public-player.git /var/azuracast/plugins/modern-public-player
```

### Step 2: Mount it read-only in `docker-compose.override.yml`

Create or edit `/var/azuracast/docker-compose.override.yml`:

```yaml
services:
  web:
    volumes:
      - /var/azuracast/plugins/modern-public-player:/var/azuracast/www/plugins/modern-public-player:ro
```

> **Note:** `COMPOSER_PLUGIN_MODE` can remain `false` (AzuraCast's default). No `composer install` or Docker image rebuild is required.

### Step 3: Restart AzuraCast

```bash
cd /var/azuracast
docker compose up -d
```

Once started, open `https://your-azuracast-domain/play-admin` to customize your stations, or visit `https://your-azuracast-domain/play/<station_shortcode>`.

---

## Persistent Storage & Configuration

Because the plugin directory is mounted **read-only (`:ro`)**, all customized station branding and uploaded logos are stored in a persistent writable directory controlled by an optional environment variable:

| Environment Variable | Default | Description |
| :--- | :--- | :--- |
| `MODERN_PLAYER_DATA_DIR` | `/var/azuracast/storage/uploads/modern-public-player` | Persistent directory storing `stations.json`, `logos/<shortcode>.<ext>`, and `pwa-icons/<shortcode>-{192,512}.png`. |

The default path lives inside AzuraCast's persistent uploads volume, so customizations and uploaded logos survive container restarts and AzuraCast updates.

To override the location, add it under `environment:` in `docker-compose.override.yml`:

```yaml
services:
  web:
    environment:
      MODERN_PLAYER_DATA_DIR: "/var/azuracast/storage/uploads/modern-public-player"
```

See [`config/stations.example.json`](config/stations.example.json) for an example branding JSON structure (you normally manage this directly through `/play-admin`).

---

## AzuraCast Sidebar Integration

Once enabled, the plugin automatically hooks `App\Event\BuildView` to load `/play-assets/panel-nav.js` inside AzuraCast's authenticated panel (`body.page-full`):

- **Station pages (`/station/{id}`):** Adds **Modern Player** (`/play/{id}`) and **Player Customizer** (`/play-admin/{id}`) directly under the **Public Pages** sidebar submenu and inside the Station Overview **Public Pages** card (linking the public player by shortcode when available).
- **Dashboard & Admin pages (`/dashboard`, `/admin`):** Adds a one-click **Modern Player** shortcut pointing to `/play-admin` in the main navigation.
- **SPA-safe:** Uses an idempotent `MutationObserver` and History API hooks so links persist cleanly across Vue route transitions without duplicating.

---

## Admin Customizer Guide

1. Sign in to AzuraCast with an account that has the **`administer settings`** permission.
2. Click **Modern Player** / **Player Customizer** in the AzuraCast sidebar, or navigate directly to **`/play-admin`**.
3. In the left inspector panel:
   - Drop or pick a station logo (max 2 MB: `PNG`, `JPG`, `WEBP`, or `SVG`) in the **instant auto-upload logo dropzone** — it previews and uploads to the server immediately — or provide an external logo URL.
   - Edit the tagline, choose a curated accent color swatch (default warm studio amber `#e8a849`) or use the synced hex/color picker, pick `Dark / Light / Auto` via the segmented control, adjust feature toggles, social links, custom footer, and **PWA settings** (enable toggle, app name/short name, theme/background colors, and auto-upload PWA icon resized to `192×192` & `512×512` PNGs).
   - Click **Save** to persist changes atomically to `stations.json` (or **Reset to Default** to revert).
4. In the right stage:
   - Switch between **Desktop**, **Mobile**, and **Embed** inside the floating device-framed Live Preview (changes preview live before saving).
   - Copy the direct player link or the ready-to-paste `<iframe>` embed snippet.

---

## Embed Widget Example

Replace `https://your-azuracast-domain` and `my_station` with your own AzuraCast URL and station shortcode:

```html
<iframe
  src="https://your-azuracast-domain/play/my_station/embed"
  title="My Station Live Player"
  width="100%"
  height="140"
  frameborder="0"
  allow="autoplay"
  loading="lazy"
  style="border: 0; border-radius: 16px; overflow: hidden;"
></iframe>
```

You can also use the query parameter form: `/play/my_station?embed=1`.

---

## Security Notes

- **Authentication & Authorization:** All `/play-admin` routes require an authenticated AzuraCast session with the `administer settings` permission.
- **CSRF Protection:** Every state-changing POST endpoint (`save`, `logo`, `logo/delete`, `pwa-icon`, `pwa-icon/delete`, `reset`) strictly validates the AzuraCast CSRF token.
- **Strict Input Validation:** Hex accent colors, theme enums, URL schemes (`http`, `https`, or relative `/`), and social links are validated server-side.
- **Safe Logo Uploads:** Maximum file size of 2 MB; MIME type is verified via `finfo` (not just file extension); allowed extensions are `png`, `jpg`, `jpeg`, `webp`, and `svg`; station shortcodes are sanitized to `[a-z0-9_-]+`; old extension variants are deleted on replacement.
- **Sandboxed SVG Delivery:** Uploaded `.svg` files are served with `Content-Security-Policy: default-src 'none'; sandbox` and `X-Content-Type-Options: nosniff`.
- **Path Traversal Protection:** `/play-assets/{file}` uses an explicit file allowlist (`player.css`, `player.js`, `admin.css`, `admin.js`, `panel-nav.js`), and `/play-uploads/logos/{file}` enforces a strict basename pattern.
- **Scoped Framing Headers:** `X-Frame-Options` is stripped **only** on embed routes (`/play/{station}/embed` and `?embed=1`); full pages and admin routes retain AzuraCast's security headers.
- **XSS-Safe Bootstrap Data:** Initial player JSON payloads are encoded with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`, and template outputs are escaped with `htmlspecialchars()`.

---

## Local Development & Testing

The repository includes a standalone, zero-dependency PHP test suite that stubs AzuraCast runtime classes and verifies branding merges, atomic writes, path traversal blocking, SVG CSP headers, XSS-safe JSON encoding, validation rules, CSRF rejection, logo MIME checks, and embed framing headers.

### Syntax check

```bash
find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
```

### Run tests

```bash
php tests/run_tests.php
```

### Upgrading from v1.x / v2.x to v2.3.0

No `docker-compose.override.yml` changes are required. Pull the latest release and reload PHP-FPM inside the container:

```bash
cd /var/azuracast/plugins/modern-public-player
git pull
cd /var/azuracast
docker compose exec web supervisorctl restart php-fpm
```

---

## Requirements

- **AzuraCast:** `0.24.x`
- **PHP:** `>= 8.3` (tested on PHP `8.3` and `8.4` in CI)
- **Extensions:** `json`, `fileinfo`, `gd` (standard in AzuraCast)

---

## License

Released under the [MIT License](LICENSE). Copyright (c) 2026 Andoru Ray (`h20ray`).
