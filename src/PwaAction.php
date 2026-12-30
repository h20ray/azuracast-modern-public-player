<?php

declare(strict_types=1);

namespace Plugin\ModernPublicPlayer;

use JsonException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

final class PwaAction
{
    public const string CACHE_VERSION = 'v2.3.0';

    private BrandingStore $store;

    public function __construct(BrandingStore $store)
    {
        $this->store = $store;
    }

    /**
     * GET /play/{station_id}/manifest.webmanifest
     *
     * @param array<string, mixed> $params
     */
    public function manifest(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $stationObj = $request->getStation();
        $stationName = (string)$stationObj->name;
        $shortName = (string)$stationObj->short_name;
        $stationDesc = (string)($stationObj->description ?? '');

        $branding = $this->store->getForStation($shortName, $stationName, $stationDesc);
        if (!$branding['pwa_enabled']) {
            return $this->notFound($response);
        }

        $safeShort = rawurlencode($shortName);
        $startUrl = '/play/' . $safeShort;
        $version = $this->store->getPwaIconVersion($shortName);
        $versionQuery = $version > 0 ? '?v=' . $version : '';

        $icon192 = $startUrl . '/icon-192.png' . $versionQuery;
        $icon512 = $startUrl . '/icon-512.png' . $versionQuery;

        $appName = trim($branding['pwa_name']) !== '' ? trim($branding['pwa_name']) : $branding['station_name'];
        $appShortName = trim($branding['pwa_short_name']) !== ''
            ? trim($branding['pwa_short_name'])
            : self::defaultShortName($branding['station_name']);
        $description = $branding['tagline'] !== ''
            ? $branding['tagline']
            : ('Listen live to ' . $branding['station_name'] . '.');

        $manifest = [
            'id' => $startUrl,
            'name' => $appName,
            'short_name' => $appShortName,
            'description' => $description,
            'start_url' => $startUrl,
            'scope' => $startUrl,
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'theme_color' => $branding['pwa_theme_color'],
            'background_color' => $branding['pwa_bg_color'],
            'icons' => [
                [
                    'src' => $icon192,
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $icon512,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $icon512,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ];

        try {
            $json = json_encode(
                $manifest,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            throw new RuntimeException('Failed to encode PWA manifest: ' . $e->getMessage(), 0, $e);
        }

        $response->getBody()->write($json);

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'no-cache');
    }

    /**
     * GET /play/{station_id}/sw.js
     *
     * @param array<string, mixed> $params
     */
    public function serviceWorker(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $stationObj = $request->getStation();
        $shortName = (string)$stationObj->short_name;
        $branding = $this->store->getForStation(
            $shortName,
            (string)$stationObj->name,
            (string)($stationObj->description ?? '')
        );

        if (!$branding['pwa_enabled']) {
            return $this->notFound($response);
        }

        $safeSlug = BrandingStore::sanitizeShortName($shortName) ?: 'station';
        $scopePath = '/play/' . rawurlencode($shortName);
        $cacheName = 'mpp-' . $safeSlug . '-' . self::CACHE_VERSION;

        $js = $this->buildServiceWorkerScript($cacheName, $scopePath);
        $response->getBody()->write($js);

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'text/javascript; charset=utf-8')
            ->withHeader('Service-Worker-Allowed', $scopePath)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'no-cache');
    }

    /**
     * GET /play/{station_id}/icon-{size:192|512}.png
     *
     * @param array<string, mixed> $params
     */
    public function icon(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $rawSize = $params['size'] ?? null;
        $size = is_numeric($rawSize) ? (int)$rawSize : 0;
        if (!in_array($size, BrandingStore::PWA_ICON_SIZES, true)) {
            return $this->notFound($response);
        }

        $stationObj = $request->getStation();
        $stationName = (string)$stationObj->name;
        $shortName = (string)$stationObj->short_name;
        $stationDesc = (string)($stationObj->description ?? '');

        $uploadedPath = $this->store->getPwaIconPath($shortName, $size);
        if ($uploadedPath !== null) {
            $bytes = @file_get_contents($uploadedPath);
            if ($bytes !== false && $bytes !== '') {
                $response->getBody()->write($bytes);
                return $response
                    ->withStatus(200)
                    ->withHeader('Content-Type', 'image/png')
                    ->withHeader('X-Content-Type-Options', 'nosniff')
                    ->withHeader('Cache-Control', 'public, max-age=3600');
            }
        }

        $branding = $this->store->getForStation($shortName, $stationName, $stationDesc);
        $initials = BrandingStore::initialsFor($branding['station_name']);
        $bytes = BrandingStore::generateDefaultIconPng($initials, $branding['accent_color'], $size);

        $response->getBody()->write($bytes);

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'image/png')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public static function defaultShortName(string $stationName): string
    {
        $trimmed = trim($stationName);
        if (function_exists('mb_substr')) {
            return mb_substr($trimmed, 0, 12, 'UTF-8');
        }

        return substr($trimmed, 0, 12);
    }

    private function buildServiceWorkerScript(string $cacheName, string $scopePath): string
    {
        $cacheJson = json_encode($cacheName, JSON_THROW_ON_ERROR);
        $scopeJson = json_encode($scopePath, JSON_THROW_ON_ERROR);

        return <<<JS
'use strict';

const CACHE_NAME = {$cacheJson};
const PLAYER_SCOPE = {$scopeJson};
const STATIC_PREFIX = '/play-assets/';
const NETWORK_ONLY_PREFIXES = ['/listen/', '/api/', '/admin', '/play-admin'];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll([
        '/play-assets/player.css',
        '/play-assets/player.js'
      ]).catch(() => undefined))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key.startsWith('mpp-') && key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') {
    return;
  }

  let url;
  try {
    url = new URL(req.url);
  } catch {
    return;
  }

  if (url.origin !== self.location.origin) {
    return;
  }

  // Always network-only for live audio streams, APIs, and admin panels.
  if (NETWORK_ONLY_PREFIXES.some((prefix) => url.pathname === prefix || url.pathname.startsWith(prefix))) {
    return;
  }

  // Stale-while-revalidate for static plugin assets.
  if (url.pathname.startsWith(STATIC_PREFIX)) {
    event.respondWith(
      caches.open(CACHE_NAME).then((cache) =>
        cache.match(req).then((cached) => {
          const network = fetch(req)
            .then((res) => {
              if (res && res.ok) {
                cache.put(req, res.clone());
              }
              return res;
            })
            .catch(() => cached || new Response('', { status: 503 }));
          return cached || network;
        })
      )
    );
    return;
  }

  // Navigation requests for this station: network-first with cached/offline fallback.
  if (req.mode === 'navigate' && url.pathname.startsWith(PLAYER_SCOPE)) {
    event.respondWith(
      fetch(req)
        .then((res) => {
          if (res && res.ok) {
            const copy = res.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, copy)).catch(() => undefined);
          }
          return res;
        })
        .catch(() =>
          caches.match(req).then((cached) =>
            cached || new Response(
              '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0b0c10;color:#f4f4f6;font-family:system-ui,sans-serif;text-align:center;padding:24px}h1{font-size:1.4rem;margin:0 0 8px}p{color:#a1a1aa;margin:0}</style></head><body><div><h1>You are offline</h1><p>Reconnect to resume the live radio stream.</p></div></body></html>',
              { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
            )
          )
        )
    );
  }
});

JS;
    }

    private function notFound(ResponseInterface $response): ResponseInterface
    {
        $response->getBody()->write('Not Found');

        return $response
            ->withStatus(404)
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'no-store');
    }
}
