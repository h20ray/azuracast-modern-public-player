<?php

declare(strict_types=1);

namespace Plugin\ModernPublicPlayer;

use BackedEnum;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

final class PlayerPageAction
{
    public const string ASSETS_BASE = '/play-assets';

    private BrandingStore $store;

    private string $templatesDir;

    public function __construct(BrandingStore $store, ?string $templatesDir = null)
    {
        $this->store = $store;
        $this->templatesDir = rtrim($templatesDir ?? dirname(__DIR__) . '/templates', "/\\");
    }

    public function player(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $query = $request->getQueryParams();
        $embed = isset($query['embed']) && in_array(strtolower((string)$query['embed']), ['1', 'true', 'yes'], true);
        $preview = !$embed && isset($query['preview']) && in_array(strtolower((string)$query['preview']), ['1', 'true', 'yes'], true);

        return $this->renderPlayer($request, $response, $embed, $preview);
    }

    public function embed(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->renderPlayer($request, $response, true, false);
    }

    /**
     * Build XSS-safe JSON suitable for embedding inside <script type="application/json">.
     *
     * @param array<string, mixed> $payload
     */
    public static function encodeBootstrapJson(array $payload): string
    {
        try {
            return json_encode(
                $payload,
                JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
                | JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE
                | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            throw new RuntimeException('Failed to encode player bootstrap JSON: ' . $e->getMessage(), 0, $e);
        }
    }

    private function renderPlayer(
        ServerRequestInterface $request,
        ResponseInterface $response,
        bool $embed,
        bool $preview = false
    ): ResponseInterface {
        $stationObj = $request->getStation();
        $baseUrl = $this->resolveBaseUrl($request);

        $stationId = (int)$stationObj->id;
        $stationName = (string)$stationObj->name;
        $shortName = (string)$stationObj->short_name;
        $stationDesc = (string)($stationObj->description ?? '');

        $branding = $this->store->getForStation($shortName, $stationName, $stationDesc);
        $mounts = $this->buildMounts($stationObj, $baseUrl, $shortName);

        $defaultListenUrl = $mounts[0]['url'] ?? ($baseUrl . '/listen/' . rawurlencode($shortName) . '/radio.mp3');
        foreach ($mounts as $mount) {
            if ($mount['is_default']) {
                $defaultListenUrl = $mount['url'];
                break;
            }
        }

        $publicUrl = $baseUrl . '/play/' . rawurlencode($shortName);
        $embedUrl = $publicUrl . '/embed';
        $pwaEnabled = (bool)($branding['pwa_enabled'] ?? true);
        $pwaVersion = $this->store->getPwaIconVersion($shortName);
        $pwaVersionQuery = $pwaVersion > 0 ? '?v=' . $pwaVersion : '';

        $station = [
            'id' => $stationId,
            'name' => $stationName,
            'short_name' => $shortName,
            'description' => $stationDesc,
            'listen_url' => $defaultListenUrl,
            'public_url' => $publicUrl,
            'embed_url' => $embedUrl,
            'nowplaying_api_url' => $baseUrl . '/api/nowplaying/' . rawurlencode($shortName),
            'sse_url' => $baseUrl . '/api/live/nowplaying/sse',
            'default_art_url' => $baseUrl . '/static/img/generic_song.jpg',
            'mounts' => $mounts,
            'pwa_enabled' => $pwaEnabled,
            'pwa_manifest_url' => '/play/' . rawurlencode($shortName) . '/manifest.webmanifest',
            'pwa_sw_url' => '/play/' . rawurlencode($shortName) . '/sw.js',
            'pwa_icon_192_url' => '/play/' . rawurlencode($shortName) . '/icon-192.png' . $pwaVersionQuery,
            'pwa_icon_512_url' => '/play/' . rawurlencode($shortName) . '/icon-512.png' . $pwaVersionQuery,
        ];

        $pageUrl = $embed ? $embedUrl : $publicUrl;
        $ogImageUrl = $this->absoluteUrl($branding['logo_url'], $baseUrl);
        if ($ogImageUrl === '') {
            $ogImageUrl = $station['default_art_url'];
        }

        $pageTitle = $branding['station_name'] . ($branding['tagline'] !== '' ? ' — ' . $branding['tagline'] : '');
        $pageDescription = $branding['tagline'] !== ''
            ? $branding['tagline']
            : ('Listen live to ' . $branding['station_name'] . '.');

        $bootstrapJson = self::encodeBootstrapJson([
            'station' => $station,
            'branding' => $branding,
            'embed' => $embed,
            'assetsBase' => self::ASSETS_BASE,
            'pageUrl' => $pageUrl,
            'embedSnippet' => AdminCustomizerAction::buildEmbedSnippet($embedUrl, $branding['station_name']),
        ]);

        $templateFile = $embed ? 'embed.php' : 'player.php';
        $html = $this->renderTemplate($this->templatesDir . DIRECTORY_SEPARATOR . $templateFile, [
            'station' => $station,
            'branding' => $branding,
            'embed' => $embed,
            'assetsBase' => self::ASSETS_BASE,
            'bootstrapJson' => $bootstrapJson,
            'pageUrl' => $pageUrl,
            'ogImageUrl' => $ogImageUrl,
            'pageTitle' => $pageTitle,
            'pageDescription' => $pageDescription,
        ]);

        $response->getBody()->write($html);

        $response = $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Cache-Control', 'no-cache');

        if ($embed) {
            // AzuraCast EnforceSecurity strips X-Frame-Options completely when set to "*".
            $response = $response
                ->withHeader('X-Frame-Options', '*')
                ->withHeader('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($preview) {
            // Allow same-origin framing inside /play-admin live preview while blocking third-party frames.
            $response = $response
                ->withHeader('X-Frame-Options', '*')
                ->withHeader('Content-Security-Policy', "frame-ancestors 'self'")
                ->withHeader('X-Robots-Tag', 'noindex, nofollow');
        } else {
            $response = $response->withHeader('X-Robots-Tag', 'index, nofollow');
        }

        return $response;
    }

    /**
     * @return list<array{name: string, url: string, bitrate: int, format: string, is_default: bool}>
     */
    private function buildMounts(object $stationObj, string $baseUrl, string $shortName): array
    {
        $mountsRaw = $stationObj->mounts ?? [];
        $mounts = [];
        $hasDefault = false;

        foreach ($mountsRaw as $mount) {
            if (!is_object($mount)) {
                continue;
            }

            if (property_exists($mount, 'is_visible_on_public_pages') && !$mount->is_visible_on_public_pages) {
                continue;
            }

            $mountName = (string)($mount->name ?? '/radio.mp3');
            $displayName = trim((string)($mount->display_name ?? ''));
            if ($displayName === '') {
                $displayName = ltrim($mountName, '/') ?: 'Main Stream';
            }

            $customUrl = trim((string)($mount->custom_listen_url ?? ''));
            if ($customUrl !== '' && BrandingStore::isValidUrl($customUrl, true)) {
                $url = $this->absoluteUrl($customUrl, $baseUrl);
            } else {
                $path = '/' . ltrim($mountName, '/');
                $url = $baseUrl . '/listen/' . rawurlencode($shortName) . $path;
            }

            $rawFormat = $mount->autodj_format ?? null;
            $format = match (true) {
                $rawFormat instanceof BackedEnum => strtolower((string)$rawFormat->value),
                is_string($rawFormat) => strtolower(trim($rawFormat)),
                default => '',
            };

            $bitrate = (int)($mount->autodj_bitrate ?? 0);
            $isDefault = (bool)($mount->is_default ?? false);
            if ($isDefault) {
                $hasDefault = true;
            }

            $mounts[] = [
                'name' => $displayName,
                'url' => $url,
                'bitrate' => $bitrate,
                'format' => $format,
                'is_default' => $isDefault,
            ];
        }

        if ($mounts === []) {
            return [
                [
                    'name' => 'Main Stream',
                    'url' => $baseUrl . '/listen/' . rawurlencode($shortName) . '/radio.mp3',
                    'bitrate' => 0,
                    'format' => 'mp3',
                    'is_default' => true,
                ],
            ];
        }

        if (!$hasDefault) {
            $mounts[0]['is_default'] = true;
        }

        usort($mounts, static fn (array $a, array $b): int => (int)$b['is_default'] <=> (int)$a['is_default']);

        return $mounts;
    }

    private function resolveBaseUrl(ServerRequestInterface $request): string
    {
        $uri = $request->getUri();
        $forwardedProto = strtolower(trim(explode(',', $request->getHeaderLine('X-Forwarded-Proto'))[0]));
        $scheme = in_array($forwardedProto, ['http', 'https'], true)
            ? $forwardedProto
            : (strtolower($uri->getScheme()) === 'https' ? 'https' : 'http');

        $host = $uri->getHost();
        if ($host === '') {
            $hostHeader = trim($request->getHeaderLine('Host'));
            $host = $hostHeader !== '' ? $hostHeader : 'localhost';
        } else {
            $port = $uri->getPort();
            if ($port !== null && !(($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))) {
                $host .= ':' . $port;
            }
        }

        return $scheme . '://' . $host;
    }

    private function absoluteUrl(string $url, string $baseUrl): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//')) {
            return rtrim($baseUrl, '/') . $trimmed;
        }

        return BrandingStore::isValidUrl($trimmed, false) ? $trimmed : '';
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function renderTemplate(string $templatePath, array $vars): string
    {
        if (!is_file($templatePath)) {
            throw new RuntimeException('Template not found: ' . $templatePath);
        }

        extract($vars, EXTR_SKIP);

        ob_start();
        try {
            require $templatePath;
            return (string)ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
