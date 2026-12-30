# AzuraCast Modern Public Player

A zero-dependency, open-source plugin for **AzuraCast 0.24.x** that adds a sleek, glassmorphism public web player, an embeddable widget, and a built-in authenticated **Admin Customizer** — with no external CDN dependencies and no Composer rebuild required.

---

## Features

- **Modern Public Player (`/play/{station}`)** — responsive glassmorphism interface inspired by Apple Music and Spotify, with `dark`, `light`, and `auto` themes and customizable accent colors.
- **Dynamic Ambient Backdrop** — full-bleed blurred background that smoothly cross-fades with the live HD album artwork.
- **Compact Embed Widget (`/play/{station}/embed` or `?embed=1`)** — horizontal card layout ready for `<iframe>` embeds on websites, portals, and sidebars.
- **Built-in Admin Customizer (`/play-admin`)** — live split-pane branding studio protected by AzuraCast authentication (`administer settings` permission) with instant preview and one-click embed snippet copying.
- **Logo Upload & Branding** — upload station logos (`PNG`, `JPG`, `WEBP`, `SVG`, max 2 MB) or link an external logo URL, set taglines, accent color, theme, toggles, social links (`Instagram`, `TikTok`, `WhatsApp`, `YouTube`, `X`, `Website`), and custom footer text.
- **Canvas Audio Visualizer** — lightweight real-time bar visualizer using Web Audio `AnalyserNode`, with graceful fallback animation when CORS or browser policy restricts element capture so playback never breaks.
- **Sleep Timer with Fade-Out** — preset durations (`15`, `30`, `45`, `60` minutes) with live countdown and smooth volume fade-out before pausing.
- **Recently Played History** — displays recent tracks with HD thumbnails, artist/title, and relative timestamps.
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
| `MODERN_PLAYER_DATA_DIR` | `/var/azuracast/storage/uploads/modern-public-player` | Persistent directory storing `stations.json` and `logos/<shortcode>.<ext>`. |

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

## Admin Customizer Guide

1. Sign in to AzuraCast with an account that has the **`administer settings`** permission.
2. Navigate to **`/play-admin`** (or click **Open Full Player** / switch stations from the top bar).
3. In the left panel:
   - Upload a station logo (max 2 MB: `PNG`, `JPG`, `WEBP`, or `SVG`) or provide an external logo URL.
   - Edit the tagline, accent color, theme (`dark` / `light` / `auto`), feature toggles, social links, and custom footer.
   - Click **Save** to persist changes atomically to `stations.json` (or **Reset to Default** to revert).
4. In the right panel:
   - Toggle between **Full Page Preview** and **Embed Widget Preview**.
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
- **CSRF Protection:** Every state-changing POST endpoint (`save`, `logo`, `logo/delete`, `reset`) strictly validates the AzuraCast CSRF token.
- **Strict Input Validation:** Hex accent colors, theme enums, URL schemes (`http`, `https`, or relative `/`), and social links are validated server-side.
- **Safe Logo Uploads:** Maximum file size of 2 MB; MIME type is verified via `finfo` (not just file extension); allowed extensions are `png`, `jpg`, `jpeg`, `webp`, and `svg`; station shortcodes are sanitized to `[a-z0-9_-]+`; old extension variants are deleted on replacement.
- **Sandboxed SVG Delivery:** Uploaded `.svg` files are served with `Content-Security-Policy: default-src 'none'; sandbox` and `X-Content-Type-Options: nosniff`.
- **Path Traversal Protection:** `/play-assets/{file}` uses an explicit file allowlist (`player.css`, `player.js`, `admin.css`, `admin.js`), and `/play-uploads/logos/{file}` enforces a strict basename pattern.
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

### Updating the plugin

```bash
cd /var/azuracast/plugins/modern-public-player
git pull
cd /var/azuracast
docker compose restart web
```

---

## Requirements

- **AzuraCast:** `0.24.x`
- **PHP:** `>= 8.3` (tested on PHP `8.3` and `8.4` in CI)
- **Extensions:** `json`, `fileinfo` (standard in AzuraCast)

---

## License

Released under the [MIT License](LICENSE). Copyright (c) 2026 Andoru Ray (`h20ray`).
