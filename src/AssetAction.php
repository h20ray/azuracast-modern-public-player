<?php

declare(strict_types=1);

namespace Plugin\ModernPublicPlayer;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AssetAction
{
    /** @var array<string, string> */
    public const array ALLOWED_ASSETS = [
        'player.css' => 'text/css; charset=utf-8',
        'player.js' => 'application/javascript; charset=utf-8',
        'admin.css' => 'text/css; charset=utf-8',
        'admin.js' => 'application/javascript; charset=utf-8',
        'panel-nav.js' => 'text/javascript; charset=utf-8',
    ];

    /** @var array<string, string> */
    private const array LOGO_MIME_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
    ];

    private BrandingStore $store;

    private string $assetsDir;

    public function __construct(BrandingStore $store, ?string $assetsDir = null)
    {
        $this->store = $store;
        $this->assetsDir = rtrim($assetsDir ?? dirname(__DIR__) . '/assets', "/\\");
    }

    /**
     * @param array<string, mixed> $params
     */
    public function serveAsset(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $file = is_string($params['file'] ?? null) ? $params['file'] : '';
        if (!array_key_exists($file, self::ALLOWED_ASSETS)) {
            return $this->notFound($response);
        }

        $baseReal = realpath($this->assetsDir);
        $fileReal = realpath($this->assetsDir . DIRECTORY_SEPARATOR . $file);
        if (
            $baseReal === false
            || $fileReal === false
            || !is_file($fileReal)
            || !$this->isWithinDirectory($fileReal, $baseReal)
        ) {
            return $this->notFound($response);
        }

        $contents = file_get_contents($fileReal);
        if ($contents === false) {
            return $this->notFound($response);
        }

        $response->getBody()->write($contents);

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', self::ALLOWED_ASSETS[$file])
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function serveLogo(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $file = is_string($params['file'] ?? null) ? $params['file'] : '';
        // Strict basename allowlist: lowercase slug + allowed image extension only.
        if (preg_match('/^[a-z0-9_-]+\.(png|jpg|jpeg|webp|svg)$/', $file, $matches) !== 1) {
            return $this->notFound($response);
        }

        $ext = strtolower($matches[1]);
        $mime = self::LOGO_MIME_TYPES[$ext] ?? null;
        if ($mime === null) {
            return $this->notFound($response);
        }

        $logosDir = $this->store->getLogosDir();
        $baseReal = realpath($logosDir);
        $fileReal = realpath($logosDir . DIRECTORY_SEPARATOR . $file);

        if (
            $baseReal === false
            || $fileReal === false
            || !is_file($fileReal)
            || !$this->isWithinDirectory($fileReal, $baseReal)
        ) {
            return $this->notFound($response);
        }

        $contents = file_get_contents($fileReal);
        if ($contents === false) {
            return $this->notFound($response);
        }

        $response->getBody()->write($contents);

        $response = $response
            ->withStatus(200)
            ->withHeader('Content-Type', $mime)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'public, max-age=86400');

        if ($ext === 'svg') {
            $response = $response->withHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        }

        return $response;
    }

    private function isWithinDirectory(string $fileReal, string $baseReal): bool
    {
        $normalizedBase = rtrim(str_replace('\\', '/', $baseReal), '/') . '/';
        $normalizedFile = str_replace('\\', '/', $fileReal);

        if (DIRECTORY_SEPARATOR === '\\') {
            return str_starts_with(strtolower($normalizedFile), strtolower($normalizedBase));
        }

        return str_starts_with($normalizedFile, $normalizedBase);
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
