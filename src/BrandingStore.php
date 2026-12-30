<?php

declare(strict_types=1);

namespace Plugin\ModernPublicPlayer;

use finfo;
use InvalidArgumentException;
use JsonException;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class BrandingStore
{
    public const string DEFAULT_DATA_DIR = '/var/azuracast/storage/uploads/modern-public-player';

    public const string DEFAULT_ACCENT_COLOR = '#e8a849';

    public const string DEFAULT_THEME = 'dark';

    public const string DEFAULT_PWA_COLOR = '#0b0c10';

    public const int MIN_PWA_ICON_PX = 64;

    public const int MAX_PWA_ICON_PX = 4096;

    /** @var list<int> */
    public const array PWA_ICON_SIZES = [192, 512];

    public const int MAX_LOGO_BYTES = 2097152; // 2 MiB

    public const string LOGO_URL_PREFIX = '/play-uploads/logos/';

    /** @var list<string> */
    public const array ALLOWED_THEMES = ['dark', 'light', 'auto'];

    /** @var list<string> */
    public const array SOCIAL_KEYS = [
        'instagram',
        'tiktok',
        'whatsapp',
        'youtube',
        'x',
        'website',
    ];

    /** @var list<string> */
    public const array ALLOWED_LOGO_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'svg'];

    /** @var array<string, list<string>> */
    private const array MIME_TO_EXTENSIONS = [
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/webp' => ['webp'],
        'image/svg+xml' => ['svg'],
    ];

    private string $dataDir;

    public function __construct(?string $dataDir = null)
    {
        if ($dataDir === null || trim($dataDir) === '') {
            $envDir = getenv('MODERN_PLAYER_DATA_DIR');
            $dataDir = ($envDir !== false && trim($envDir) !== '')
                ? trim($envDir)
                : self::DEFAULT_DATA_DIR;
        }

        $this->dataDir = rtrim($dataDir, "/\\");
    }

    public function getDataDir(): string
    {
        return $this->dataDir;
    }

    public function getConfigPath(): string
    {
        return $this->dataDir . DIRECTORY_SEPARATOR . 'stations.json';
    }

    public function getLogosDir(): string
    {
        return $this->dataDir . DIRECTORY_SEPARATOR . 'logos';
    }

    public function getPwaIconsDir(): string
    {
        return $this->dataDir . DIRECTORY_SEPARATOR . 'pwa-icons';
    }

    public static function sanitizeShortName(string $shortName): string
    {
        $sanitized = preg_replace('/[^a-z0-9_-]+/', '', strtolower(trim($shortName)));
        return is_string($sanitized) ? $sanitized : '';
    }

    public static function isValidHexColor(string $value): bool
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', trim($value)) === 1;
    }

    public static function normalizeHexColor(string $value, string $fallback = self::DEFAULT_ACCENT_COLOR): string
    {
        $trimmed = trim($value);
        if (self::isValidHexColor($trimmed)) {
            return strtolower($trimmed);
        }

        return self::isValidHexColor($fallback)
            ? strtolower($fallback)
            : self::DEFAULT_ACCENT_COLOR;
    }

    public static function normalizeTheme(string $value, string $fallback = self::DEFAULT_THEME): string
    {
        $trimmed = strtolower(trim($value));
        if (in_array($trimmed, self::ALLOWED_THEMES, true)) {
            return $trimmed;
        }

        return in_array($fallback, self::ALLOWED_THEMES, true)
            ? $fallback
            : self::DEFAULT_THEME;
    }

    public static function isValidUrl(string $value, bool $allowRelative = true): bool
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return false;
        }

        // Reject ASCII control characters, whitespace, and backslashes.
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $trimmed) === 1) {
            return false;
        }

        if (str_starts_with($trimmed, '/')) {
            if (!$allowRelative) {
                return false;
            }
            // Reject protocol-relative URLs like "//evil.example".
            if (str_starts_with($trimmed, '//')) {
                return false;
            }
            return true;
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = (string)($parts['host'] ?? '');
        return $host !== '';
    }

    public static function normalizeSocialUrl(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (!self::isValidUrl($trimmed, false)) {
            throw new InvalidArgumentException('Social links must be valid http:// or https:// URLs.');
        }

        return $trimmed;
    }

    /**
     * Returns all stored records from stations.json (including optional "_default").
     *
     * @return array<string, array<string, mixed>>
     */
    public function readAll(): array
    {
        $path = $this->getConfigPath();
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        if (!is_array($decoded)) {
            return [];
        }

        $clean = [];
        foreach ($decoded as $key => $val) {
            if (is_string($key) && is_array($val)) {
                $clean[$key] = $val;
            }
        }

        return $clean;
    }

    public function hasCustom(string $shortName): bool
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '') {
            return false;
        }

        $all = $this->readAll();
        return isset($all[$key]) && $all[$key] !== [];
    }

    /**
     * Returns merged branding matching the shared frontend/backend contract.
     *
     * @return array{
     *   station_name: string,
     *   short_name: string,
     *   tagline: string,
     *   logo_url: string,
     *   logo_file: string,
     *   accent_color: string,
     *   theme: string,
     *   show_visualizer: bool,
     *   show_history: bool,
     *   show_listeners: bool,
     *   show_sleep_timer: bool,
     *   socials: array<string, string>,
     *   custom_footer: string
     * }
     */
    public function getForStation(string $shortName, string $stationName, string $stationDesc = ''): array
    {
        $safeShort = self::sanitizeShortName($shortName);
        $all = $this->readAll();

        $defaults = $this->baseDefaults($safeShort !== '' ? $safeShort : $shortName, $stationName, $stationDesc);

        if (isset($all['_default']) && is_array($all['_default'])) {
            $defaults = $this->mergeBranding($defaults, $all['_default'], true);
        }

        if ($safeShort !== '' && isset($all[$safeShort]) && is_array($all[$safeShort])) {
            $defaults = $this->mergeBranding($defaults, $all[$safeShort], false);
        }

        // Keep logo_url coherent with a locally uploaded logo_file if present.
        if ($defaults['logo_file'] !== '') {
            $fileName = basename($defaults['logo_file']);
            if ($this->isAllowedLogoFilename($fileName)) {
                $defaults['logo_file'] = $fileName;
                if ($defaults['logo_url'] === '') {
                    $defaults['logo_url'] = self::LOGO_URL_PREFIX . $fileName;
                }
            } else {
                $defaults['logo_file'] = '';
            }
        }

        // PWA icon metadata: sanitize filename and expose a default icon route when no custom URL is saved.
        if ($defaults['pwa_icon_file'] !== '') {
            $pwaFile = basename((string)$defaults['pwa_icon_file']);
            $defaults['pwa_icon_file'] = self::isAllowedPwaIconFilename($pwaFile) ? $pwaFile : '';
        }
        if ($defaults['pwa_icon_url'] === '' || !self::isValidUrl((string)$defaults['pwa_icon_url'], true)) {
            $defaults['pwa_icon_url'] = $safeShort !== ''
                ? '/play/' . rawurlencode($safeShort) . '/icon-192.png'
                : '';
        }

        // Never leak unsafe URLs to templates.
        if ($defaults['logo_url'] !== '' && !self::isValidUrl($defaults['logo_url'], true)) {
            $defaults['logo_url'] = '';
        }

        foreach (self::SOCIAL_KEYS as $socialKey) {
            $url = $defaults['socials'][$socialKey] ?? '';
            if ($url !== '' && !self::isValidUrl($url, false)) {
                $defaults['socials'][$socialKey] = '';
            }
        }

        return $defaults;
    }

    /**
     * Save sanitized branding overrides for a station atomically.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed> The saved station override record.
     */
    public function saveForStation(string $shortName, array $input): array
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '') {
            throw new InvalidArgumentException('Invalid station short name.');
        }

        $all = $this->readAll();
        $existing = isset($all[$key]) && is_array($all[$key]) ? $all[$key] : [];
        $record = $existing;

        if (array_key_exists('tagline', $input)) {
            $record['tagline'] = $this->sanitizeSingleLine((string)$input['tagline'], 240);
        }

        if (array_key_exists('custom_footer', $input)) {
            $record['custom_footer'] = $this->sanitizeSingleLine((string)$input['custom_footer'], 280);
        }

        if (array_key_exists('accent_color', $input)) {
            $color = trim((string)$input['accent_color']);
            if (!self::isValidHexColor($color)) {
                throw new InvalidArgumentException('Accent color must be a valid #RRGGBB hex value.');
            }
            $record['accent_color'] = strtolower($color);
        }

        if (array_key_exists('theme', $input)) {
            $theme = strtolower(trim((string)$input['theme']));
            if (!in_array($theme, self::ALLOWED_THEMES, true)) {
                throw new InvalidArgumentException('Theme must be one of: dark, light, auto.');
            }
            $record['theme'] = $theme;
        }

        foreach (['show_visualizer', 'show_history', 'show_listeners', 'show_sleep_timer'] as $flag) {
            if (array_key_exists($flag, $input)) {
                $record[$flag] = (bool)$input[$flag];
            }
        }

        if (array_key_exists('logo_url', $input)) {
            $logoUrl = trim((string)$input['logo_url']);
            if ($logoUrl === '') {
                $record['logo_url'] = '';
            } else {
                if (!self::isValidUrl($logoUrl, true)) {
                    throw new InvalidArgumentException('Logo URL must start with https://, http://, or /.');
                }
                $record['logo_url'] = $logoUrl;
                // If admin sets an external logo URL that isn't the local uploaded path, detach logo_file metadata.
                if (!str_starts_with($logoUrl, self::LOGO_URL_PREFIX)) {
                    $record['logo_file'] = '';
                }
            }
        }

        if (array_key_exists('logo_file', $input)) {
            $logoFile = trim((string)$input['logo_file']);
            if ($logoFile === '') {
                $record['logo_file'] = '';
            } elseif ($this->isAllowedLogoFilename($logoFile)) {
                $record['logo_file'] = $logoFile;
            } else {
                throw new InvalidArgumentException('Invalid logo filename.');
            }
        }

        if (array_key_exists('socials', $input) && is_array($input['socials'])) {
            $socials = [];
            $existingSocials = isset($existing['socials']) && is_array($existing['socials']) ? $existing['socials'] : [];
            foreach (self::SOCIAL_KEYS as $socialKey) {
                if (array_key_exists($socialKey, $input['socials'])) {
                    $socials[$socialKey] = self::normalizeSocialUrl((string)$input['socials'][$socialKey]);
                } elseif (array_key_exists($socialKey, $existingSocials)) {
                    $existingUrl = (string)$existingSocials[$socialKey];
                    $socials[$socialKey] = ($existingUrl !== '' && self::isValidUrl($existingUrl, false)) ? $existingUrl : '';
                }
            }
            $record['socials'] = $socials;
        }

        $record = $this->applyPwaFields($record, $input, true);

        $all[$key] = $record;
        $this->writeAll($all);

        return $record;
    }

    /**
     * Save a default template record under "_default".
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveDefaults(array $input): array
    {
        $all = $this->readAll();
        $existing = isset($all['_default']) && is_array($all['_default']) ? $all['_default'] : [];
        $record = $existing;

        if (array_key_exists('tagline', $input)) {
            $record['tagline'] = $this->sanitizeSingleLine((string)$input['tagline'], 240);
        }
        if (array_key_exists('custom_footer', $input)) {
            $record['custom_footer'] = $this->sanitizeSingleLine((string)$input['custom_footer'], 280);
        }
        if (array_key_exists('accent_color', $input)) {
            $color = trim((string)$input['accent_color']);
            if (!self::isValidHexColor($color)) {
                throw new InvalidArgumentException('Accent color must be a valid #RRGGBB hex value.');
            }
            $record['accent_color'] = strtolower($color);
        }
        if (array_key_exists('theme', $input)) {
            $theme = strtolower(trim((string)$input['theme']));
            if (!in_array($theme, self::ALLOWED_THEMES, true)) {
                throw new InvalidArgumentException('Theme must be one of: dark, light, auto.');
            }
            $record['theme'] = $theme;
        }
        foreach (['show_visualizer', 'show_history', 'show_listeners', 'show_sleep_timer'] as $flag) {
            if (array_key_exists($flag, $input)) {
                $record[$flag] = (bool)$input[$flag];
            }
        }
        if (array_key_exists('logo_url', $input)) {
            $logoUrl = trim((string)$input['logo_url']);
            if ($logoUrl !== '' && !self::isValidUrl($logoUrl, true)) {
                throw new InvalidArgumentException('Logo URL must start with https://, http://, or /.');
            }
            $record['logo_url'] = $logoUrl;
        }
        if (array_key_exists('socials', $input) && is_array($input['socials'])) {
            $socials = [];
            foreach (self::SOCIAL_KEYS as $socialKey) {
                $socials[$socialKey] = self::normalizeSocialUrl((string)($input['socials'][$socialKey] ?? ''));
            }
            $record['socials'] = $socials;
        }

        $record = $this->applyPwaFields($record, $input, false);

        $all['_default'] = $record;
        $this->writeAll($all);

        return $record;
    }

    /**
     * Reset a station back to defaults and delete any uploaded logo files.
     */
    public function resetStation(string $shortName): void
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '') {
            throw new InvalidArgumentException('Invalid station short name.');
        }

        $this->deleteLogoVariants($key);
        $this->deletePwaIconFiles($key);

        $all = $this->readAll();
        if (array_key_exists($key, $all)) {
            unset($all[$key]);
            $this->writeAll($all);
        }
    }

    /**
     * Validate and store an uploaded PSR-7 logo file.
     *
     * @return array{filename: string, url: string, mime: string, size: int}
     */
    public function saveUploadedLogo(string $shortName, UploadedFileInterface $uploadedFile): array
    {
        $error = $uploadedFile->getError();
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException($this->uploadErrorMessage($error));
        }

        $size = $uploadedFile->getSize();
        if ($size !== null && $size > self::MAX_LOGO_BYTES) {
            throw new InvalidArgumentException('Logo file exceeds the 2 MB maximum size.');
        }

        $stream = $uploadedFile->getStream();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        // Read at most MAX_LOGO_BYTES + 1 to enforce size even if getSize() is null/spoofed.
        $bytes = $stream->read(self::MAX_LOGO_BYTES + 1);
        if ($bytes === '' || strlen($bytes) > self::MAX_LOGO_BYTES) {
            throw new InvalidArgumentException(
                $bytes === '' ? 'Logo file is empty.' : 'Logo file exceeds the 2 MB maximum size.'
            );
        }

        return $this->saveLogoBytes($shortName, $bytes, (string)($uploadedFile->getClientFilename() ?? ''));
    }

    /**
     * Validate and store raw logo bytes under <dataDir>/logos/<shortcode>.<ext>.
     *
     * @return array{filename: string, url: string, mime: string, size: int}
     */
    public function saveLogoBytes(string $shortName, string $bytes, string $originalFilename = ''): array
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '') {
            throw new InvalidArgumentException('Invalid station short name.');
        }

        $size = strlen($bytes);
        if ($size === 0) {
            throw new InvalidArgumentException('Logo file is empty.');
        }
        if ($size > self::MAX_LOGO_BYTES) {
            throw new InvalidArgumentException('Logo file exceeds the 2 MB maximum size.');
        }

        $detected = self::detectAndValidateLogo($bytes, $originalFilename);
        $ext = $detected['ext'];
        $mime = $detected['mime'];

        $logosDir = $this->getLogosDir();
        $this->ensureDirectory($logosDir);

        // Remove any previous extension variants before writing the new one.
        $this->deleteLogoVariants($key);

        $filename = $key . '.' . $ext;
        $targetPath = $logosDir . DIRECTORY_SEPARATOR . $filename;
        $this->atomicWriteFile($targetPath, $bytes);

        $url = self::LOGO_URL_PREFIX . $filename;
        $this->saveForStation($key, [
            'logo_file' => $filename,
            'logo_url' => $url,
        ]);

        return [
            'filename' => $filename,
            'url' => $url,
            'mime' => $mime,
            'size' => $size,
        ];
    }

    /**
     * Delete any locally uploaded logo for the station and clear logo_file (and local logo_url).
     */
    public function deleteLogo(string $shortName): bool
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '') {
            throw new InvalidArgumentException('Invalid station short name.');
        }

        $deleted = $this->deleteLogoVariants($key);

        $all = $this->readAll();
        if (isset($all[$key]) && is_array($all[$key])) {
            $changed = false;
            if (($all[$key]['logo_file'] ?? '') !== '') {
                $all[$key]['logo_file'] = '';
                $changed = true;
            }
            $currentUrl = (string)($all[$key]['logo_url'] ?? '');
            if ($currentUrl !== '' && str_starts_with($currentUrl, self::LOGO_URL_PREFIX)) {
                $all[$key]['logo_url'] = '';
                $changed = true;
            }
            if ($changed) {
                $this->writeAll($all);
            }
        }

        return $deleted;
    }

    /**
     * Inspect magic bytes using finfo and validate extension/content safety.
     *
     * @return array{ext: string, mime: string}
     */
    public static function detectAndValidateLogo(string $bytes, string $originalFilename = ''): array
    {
        if (!class_exists(finfo::class)) {
            throw new RuntimeException('PHP fileinfo extension is required to validate uploaded logos.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string)($finfo->buffer($bytes) ?: ''));
        $clientExt = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));

        // Handle SVG files that libmagic classifies as text/xml, application/xml, or text/plain.
        if (
            $detectedMime === 'image/svg+xml'
            || (
                in_array($detectedMime, ['text/xml', 'application/xml', 'text/plain'], true)
                && ($clientExt === 'svg' || self::looksLikeSvg($bytes))
            )
        ) {
            if (!self::looksLikeSvg($bytes)) {
                throw new InvalidArgumentException('Uploaded SVG file is invalid or malformed.');
            }
            if (self::hasDangerousSvgConstruct($bytes)) {
                throw new InvalidArgumentException('Uploaded SVG contains disallowed active or external constructs.');
            }
            if ($clientExt !== '' && $clientExt !== 'svg') {
                throw new InvalidArgumentException('Logo file extension does not match detected SVG content.');
            }
            return [
                'ext' => 'svg',
                'mime' => 'image/svg+xml',
            ];
        }

        if (!isset(self::MIME_TO_EXTENSIONS[$detectedMime])) {
            throw new InvalidArgumentException(
                'Unsupported logo format. Allowed formats: PNG, JPG, JPEG, WebP, SVG.'
            );
        }

        $allowedExts = self::MIME_TO_EXTENSIONS[$detectedMime];
        if ($clientExt !== '' && !in_array($clientExt, $allowedExts, true)) {
            throw new InvalidArgumentException(
                sprintf('Logo file extension (.%s) does not match detected MIME type (%s).', $clientExt, $detectedMime)
            );
        }

        $ext = ($clientExt !== '' && in_array($clientExt, $allowedExts, true))
            ? $clientExt
            : $allowedExts[0];

        return [
            'ext' => $ext,
            'mime' => $detectedMime,
        ];
    }

    private static function looksLikeSvg(string $bytes): bool
    {
        $trimmed = ltrim($bytes);
        if (str_starts_with($trimmed, "\xEF\xBB\xBF")) {
            $trimmed = ltrim(substr($trimmed, 3));
        }

        return preg_match('/<svg\b[^>]*>/i', $trimmed) === 1
            && stripos($trimmed, '</svg>') !== false;
    }

    private static function hasDangerousSvgConstruct(string $bytes): bool
    {
        // Block DOCTYPE/ENTITY expansion (XXE), <script>, <foreignObject>, and inline event handlers.
        $patterns = [
            '/<!doctype\b/i',
            '/<!entity\b/i',
            '/<\s*script\b/i',
            '/<\s*foreignobject\b/i',
            '/\bon[a-z]+\s*=/i',
            '/javascript\s*:/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $bytes) === 1) {
                return true;
            }
        }

        return false;
    }

    public static function isAllowedPwaIconFilename(string $filename): bool
    {
        return preg_match('/^[a-z0-9_-]+(?:-(?:192|512))?\.(?:png|svg)$/', $filename) === 1;
    }

    /**
     * Two-letter ASCII monogram for generated icons (falls back to "FM").
     */
    public static function initialsFor(string $name): string
    {
        $initials = '';
        foreach (preg_split('/\s+/u', trim($name)) ?: [] as $word) {
            $letter = preg_replace('/[^A-Za-z0-9]/', '', (string)$word);
            if (!is_string($letter) || $letter === '') {
                continue;
            }
            $initials .= strtoupper($letter[0]);
            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'FM';
    }

    /**
     * Returns the safe realpath of an uploaded PWA PNG icon, or null when missing.
     */
    public function getPwaIconPath(string $shortName, int $size): ?string
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '' || !in_array($size, self::PWA_ICON_SIZES, true)) {
            return null;
        }

        $baseReal = realpath($this->getPwaIconsDir());
        $fileReal = realpath($this->getPwaIconsDir() . DIRECTORY_SEPARATOR . $key . '-' . $size . '.png');
        if ($baseReal === false || $fileReal === false || !is_file($fileReal) || dirname($fileReal) !== $baseReal) {
            return null;
        }

        return $fileReal;
    }

    /**
     * Cache-busting version (file mtime) of the uploaded PWA icon, or 0 when none exists.
     */
    public function getPwaIconVersion(string $shortName): int
    {
        foreach (array_reverse(self::PWA_ICON_SIZES) as $size) {
            $path = $this->getPwaIconPath($shortName, $size);
            if ($path !== null) {
                $mtime = @filemtime($path);
                return $mtime === false ? 0 : $mtime;
            }
        }

        return 0;
    }

    /**
     * Validate and store an uploaded PWA app icon (PSR-7).
     *
     * @return array{filename: string, url: string, mime: string, size: int, rasterized: bool}
     */
    public function saveUploadedPwaIcon(string $shortName, UploadedFileInterface $uploadedFile): array
    {
        $error = $uploadedFile->getError();
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException($this->uploadErrorMessage($error));
        }

        $size = $uploadedFile->getSize();
        if ($size !== null && $size > self::MAX_LOGO_BYTES) {
            throw new InvalidArgumentException('App icon exceeds the 2 MB maximum size.');
        }

        $stream = $uploadedFile->getStream();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $bytes = $stream->read(self::MAX_LOGO_BYTES + 1);
        if ($bytes === '' || strlen($bytes) > self::MAX_LOGO_BYTES) {
            throw new InvalidArgumentException(
                $bytes === '' ? 'App icon file is empty.' : 'App icon exceeds the 2 MB maximum size.'
            );
        }

        return $this->savePwaIconBytes($shortName, $bytes, (string)($uploadedFile->getClientFilename() ?? ''));
    }

    /**
     * Validate raw icon bytes, then write <shortcode>-192.png and <shortcode>-512.png (raster) or
     * <shortcode>.svg (SVG; PNG routes then keep serving the generated badge).
     *
     * @return array{filename: string, url: string, mime: string, size: int, rasterized: bool}
     */
    public function savePwaIconBytes(string $shortName, string $bytes, string $originalFilename = ''): array
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '') {
            throw new InvalidArgumentException('Invalid station short name.');
        }

        $size = strlen($bytes);
        if ($size === 0) {
            throw new InvalidArgumentException('App icon file is empty.');
        }
        if ($size > self::MAX_LOGO_BYTES) {
            throw new InvalidArgumentException('App icon exceeds the 2 MB maximum size.');
        }

        $detected = self::detectAndValidateLogo($bytes, $originalFilename);
        $iconsDir = $this->getPwaIconsDir();

        if ($detected['ext'] === 'svg') {
            $this->ensureDirectory($iconsDir);
            $this->deletePwaIconFiles($key);
            $filename = $key . '.svg';
            $this->atomicWriteFile($iconsDir . DIRECTORY_SEPARATOR . $filename, $bytes);
            $rasterized = false;
        } else {
            self::assertGdAvailable();
            $info = @getimagesizefromstring($bytes);
            if (!is_array($info)) {
                throw new InvalidArgumentException('Uploaded app icon is not a readable image.');
            }
            $width = (int)$info[0];
            $height = (int)$info[1];
            if (min($width, $height) < self::MIN_PWA_ICON_PX) {
                throw new InvalidArgumentException(
                    sprintf('App icon must be at least %1$dx%1$d pixels.', self::MIN_PWA_ICON_PX)
                );
            }
            if (max($width, $height) > self::MAX_PWA_ICON_PX) {
                throw new InvalidArgumentException(
                    sprintf('App icon must not exceed %1$dx%1$d pixels.', self::MAX_PWA_ICON_PX)
                );
            }

            // Render both sizes before touching disk so a failure never leaves a half-written set.
            $rendered = [];
            foreach (self::PWA_ICON_SIZES as $px) {
                $rendered[$px] = self::resizeSquarePng($bytes, $px);
            }

            $this->ensureDirectory($iconsDir);
            $this->deletePwaIconFiles($key);
            foreach ($rendered as $px => $png) {
                $this->atomicWriteFile($iconsDir . DIRECTORY_SEPARATOR . $key . '-' . $px . '.png', $png);
            }
            $filename = $key . '-512.png';
            $rasterized = true;
        }

        $this->saveForStation($key, ['pwa_icon_file' => $filename]);

        return [
            'filename' => $filename,
            'url' => '/play/' . rawurlencode($key) . '/icon-192.png',
            'mime' => $detected['mime'],
            'size' => $size,
            'rasterized' => $rasterized,
        ];
    }

    /**
     * Delete uploaded PWA icon files and clear pwa_icon_file / pwa_icon_url.
     */
    public function deletePwaIcon(string $shortName): void
    {
        $key = self::sanitizeShortName($shortName);
        if ($key === '') {
            throw new InvalidArgumentException('Invalid station short name.');
        }

        $this->deletePwaIconFiles($key);

        $all = $this->readAll();
        if (isset($all[$key]) && is_array($all[$key])) {
            $changed = false;
            foreach (['pwa_icon_file', 'pwa_icon_url'] as $field) {
                if (($all[$key][$field] ?? '') !== '') {
                    $all[$key][$field] = '';
                    $changed = true;
                }
            }
            if ($changed) {
                $this->writeAll($all);
            }
        }
    }

    /**
     * Render a deterministic obsidian badge (accent glow + monogram) as PNG bytes.
     */
    public static function generateDefaultIconPng(string $initials, string $accentHex, int $size): string
    {
        self::assertGdAvailable();
        $size = max(16, min(1024, $size));
        $accent = self::normalizeHexColor($accentHex);
        $ar = (int)hexdec(substr($accent, 1, 2));
        $ag = (int)hexdec(substr($accent, 3, 2));
        $ab = (int)hexdec(substr($accent, 5, 2));

        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, true);
        imagesavealpha($img, true);
        imagefilledrectangle($img, 0, 0, $size, $size, (int)imagecolorallocate($img, 12, 13, 16));

        // Soft accent glow: stacked translucent discs, densest near the centre.
        $cx = intdiv($size, 2);
        $cy = (int)round($size * 0.46);
        $steps = 28;
        $glow = (int)imagecolorallocatealpha($img, $ar, $ag, $ab, 123);
        for ($i = 0; $i < $steps; $i++) {
            $radius = (int)round($size * 0.5 * (1 - $i / $steps));
            if ($radius > 0) {
                imagefilledellipse($img, $cx, $cy, $radius * 2, $radius * 2, $glow);
            }
        }

        // Monogram: render with the built-in bitmap font, upscale nearest-neighbour, then smooth down.
        $text = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($initials));
        $text = substr(is_string($text) && $text !== '' ? $text : 'FM', 0, 2);
        $charW = 9;
        $charH = 15;
        $tw = $charW * strlen($text);
        $mask = imagecreatetruecolor($tw, $charH);
        imagealphablending($mask, false);
        imagefilledrectangle($mask, 0, 0, $tw, $charH, (int)imagecolorallocatealpha($mask, 0, 0, 0, 127));
        imagesavealpha($mask, true);
        imagestring($mask, 5, 0, 0, $text, (int)imagecolorallocate($mask, 244, 244, 246));

        $targetH = max(8, (int)round($size * 0.30));
        $targetW = (int)round($tw * $targetH / $charH);
        $k = max(1, (int)ceil($targetH / $charH));
        $big = imagecreatetruecolor($tw * $k, $charH * $k);
        imagealphablending($big, false);
        imagesavealpha($big, true);
        imagefilledrectangle($big, 0, 0, $tw * $k, $charH * $k, (int)imagecolorallocatealpha($big, 0, 0, 0, 127));
        imagecopyresized($big, $mask, 0, 0, 0, 0, $tw * $k, $charH * $k, $tw, $charH);

        $dx = intdiv($size - $targetW, 2);
        $dy = (int)round($size * 0.46 - $targetH / 2);
        imagealphablending($img, true);
        imagecopyresampled($img, $big, $dx, $dy, 0, 0, $targetW, $targetH, $tw * $k, $charH * $k);

        // Accent underline bar.
        $barW = (int)round($size * 0.16);
        $barH = max(2, (int)round($size * 0.026));
        $barX = intdiv($size - $barW, 2);
        $barY = $dy + $targetH + (int)round($size * 0.05);
        imagefilledrectangle(
            $img,
            $barX,
            $barY,
            $barX + $barW,
            $barY + $barH,
            (int)imagecolorallocate($img, $ar, $ag, $ab)
        );

        return self::encodePng($img);
    }

    private static function assertGdAvailable(): void
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
            throw new RuntimeException('PHP gd extension is required to process PWA icons.');
        }
    }

    private static function encodePng(\GdImage $image): string
    {
        ob_start();
        $ok = imagepng($image, null, 6);
        $data = ob_get_clean();
        if (!$ok || !is_string($data) || $data === '') {
            throw new RuntimeException('Failed to encode PNG image.');
        }

        return $data;
    }

    /**
     * Alpha-preserving centre-crop to a square, resampled to $size x $size PNG.
     */
    private static function resizeSquarePng(string $bytes, int $size): string
    {
        $src = @imagecreatefromstring($bytes);
        if (!$src instanceof \GdImage) {
            throw new InvalidArgumentException('Uploaded app icon could not be decoded as an image.');
        }

        if (!imageistruecolor($src)) {
            imagepalettetotruecolor($src);
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $sx = intdiv($w - $side, 2);
        $sy = intdiv($h - $side, 2);

        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefilledrectangle($dst, 0, 0, $size, $size, (int)imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $size, $size, $side, $side);

        return self::encodePng($dst);
    }

    private function deletePwaIconFiles(string $sanitizedShortName): void
    {
        $dir = $this->getPwaIconsDir();
        if (!is_dir($dir)) {
            return;
        }

        $names = [$sanitizedShortName . '.svg'];
        foreach (self::PWA_ICON_SIZES as $px) {
            $names[] = $sanitizedShortName . '-' . $px . '.png';
        }
        foreach ($names as $name) {
            $candidate = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_file($candidate)) {
                @unlink($candidate);
            }
        }
    }

    /**
     * @param array<string, mixed> $record
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function applyPwaFields(array $record, array $input, bool $stationScope): array
    {
        if (array_key_exists('pwa_enabled', $input)) {
            $record['pwa_enabled'] = (bool)$input['pwa_enabled'];
        }
        if (array_key_exists('pwa_name', $input)) {
            $record['pwa_name'] = $this->sanitizeSingleLine((string)$input['pwa_name'], 45);
        }
        if (array_key_exists('pwa_short_name', $input)) {
            $record['pwa_short_name'] = $this->sanitizeSingleLine((string)$input['pwa_short_name'], 12);
        }

        foreach (['pwa_theme_color', 'pwa_bg_color'] as $colorKey) {
            if (!array_key_exists($colorKey, $input)) {
                continue;
            }
            $color = trim((string)$input[$colorKey]);
            if ($color === '') {
                unset($record[$colorKey]);
            } elseif (!self::isValidHexColor($color)) {
                throw new InvalidArgumentException('App colors must be valid #RRGGBB hex values.');
            } else {
                $record[$colorKey] = strtolower($color);
            }
        }

        if ($stationScope && array_key_exists('pwa_icon_file', $input)) {
            $file = trim((string)$input['pwa_icon_file']);
            if ($file !== '' && !self::isAllowedPwaIconFilename($file)) {
                throw new InvalidArgumentException('Invalid app icon filename.');
            }
            $record['pwa_icon_file'] = $file;
        }

        if ($stationScope && array_key_exists('pwa_icon_url', $input)) {
            $url = trim((string)$input['pwa_icon_url']);
            if ($url !== '' && !self::isValidUrl($url, true)) {
                throw new InvalidArgumentException('App icon URL must start with https://, http://, or /.');
            }
            $record['pwa_icon_url'] = $url;
        }

        return $record;
    }

    private function deleteLogoVariants(string $sanitizedShortName): bool
    {
        $logosDir = $this->getLogosDir();
        if (!is_dir($logosDir)) {
            return false;
        }

        $deleted = false;
        foreach (self::ALLOWED_LOGO_EXTENSIONS as $ext) {
            $candidate = $logosDir . DIRECTORY_SEPARATOR . $sanitizedShortName . '.' . $ext;
            if (is_file($candidate)) {
                if (@unlink($candidate)) {
                    $deleted = true;
                }
            }
        }

        return $deleted;
    }

    private function isAllowedLogoFilename(string $filename): bool
    {
        return preg_match('/^[a-z0-9_-]+\.(png|jpg|jpeg|webp|svg)$/', $filename) === 1;
    }

    /**
     * @return array{
     *   station_name: string,
     *   short_name: string,
     *   tagline: string,
     *   logo_url: string,
     *   logo_file: string,
     *   accent_color: string,
     *   theme: string,
     *   show_visualizer: bool,
     *   show_history: bool,
     *   show_listeners: bool,
     *   show_sleep_timer: bool,
     *   socials: array<string, string>,
     *   custom_footer: string
     * }
     */
    private function baseDefaults(string $shortName, string $stationName, string $stationDesc): array
    {
        $socials = [];
        foreach (self::SOCIAL_KEYS as $socialKey) {
            $socials[$socialKey] = '';
        }

        return [
            'station_name' => $stationName,
            'short_name' => $shortName,
            'tagline' => $this->sanitizeSingleLine($stationDesc, 240),
            'logo_url' => '',
            'logo_file' => '',
            'accent_color' => self::DEFAULT_ACCENT_COLOR,
            'theme' => self::DEFAULT_THEME,
            'show_visualizer' => true,
            'show_history' => true,
            'show_listeners' => true,
            'show_sleep_timer' => true,
            'socials' => $socials,
            'custom_footer' => '',
            'pwa_enabled' => true,
            'pwa_name' => '',
            'pwa_short_name' => '',
            'pwa_theme_color' => self::DEFAULT_PWA_COLOR,
            'pwa_bg_color' => self::DEFAULT_PWA_COLOR,
            'pwa_icon_file' => '',
            'pwa_icon_url' => '',
        ];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function mergeBranding(array $base, array $override, bool $isGlobalDefault): array
    {
        if (array_key_exists('tagline', $override) && is_string($override['tagline'])) {
            $tagline = $this->sanitizeSingleLine($override['tagline'], 240);
            if (!$isGlobalDefault || $tagline !== '') {
                $base['tagline'] = $tagline;
            }
        }

        if (array_key_exists('logo_url', $override) && is_string($override['logo_url'])) {
            $logoUrl = trim($override['logo_url']);
            if ($logoUrl === '' && !$isGlobalDefault) {
                $base['logo_url'] = '';
            } elseif ($logoUrl !== '' && self::isValidUrl($logoUrl, true)) {
                $base['logo_url'] = $logoUrl;
            }
        }

        if (array_key_exists('logo_file', $override) && is_string($override['logo_file'])) {
            $logoFile = trim($override['logo_file']);
            if (!$isGlobalDefault) {
                $base['logo_file'] = $logoFile;
            }
        }

        if (array_key_exists('accent_color', $override) && is_string($override['accent_color'])) {
            $base['accent_color'] = self::normalizeHexColor($override['accent_color'], (string)$base['accent_color']);
        }

        if (array_key_exists('theme', $override) && is_string($override['theme'])) {
            $base['theme'] = self::normalizeTheme($override['theme'], (string)$base['theme']);
        }

        foreach (['show_visualizer', 'show_history', 'show_listeners', 'show_sleep_timer'] as $flag) {
            if (array_key_exists($flag, $override) && is_bool($override[$flag])) {
                $base[$flag] = $override[$flag];
            }
        }

        if (array_key_exists('socials', $override) && is_array($override['socials'])) {
            foreach (self::SOCIAL_KEYS as $socialKey) {
                if (array_key_exists($socialKey, $override['socials']) && is_string($override['socials'][$socialKey])) {
                    $url = trim($override['socials'][$socialKey]);
                    if ($url === '' && !$isGlobalDefault) {
                        $base['socials'][$socialKey] = '';
                    } elseif ($url !== '' && self::isValidUrl($url, false)) {
                        $base['socials'][$socialKey] = $url;
                    }
                }
            }
        }

        if (array_key_exists('pwa_enabled', $override) && is_bool($override['pwa_enabled'])) {
            $base['pwa_enabled'] = $override['pwa_enabled'];
        }

        foreach (['pwa_name' => 45, 'pwa_short_name' => 12] as $nameKey => $maxLen) {
            if (array_key_exists($nameKey, $override) && is_string($override[$nameKey])) {
                $value = $this->sanitizeSingleLine($override[$nameKey], $maxLen);
                if (!$isGlobalDefault || $value !== '') {
                    $base[$nameKey] = $value;
                }
            }
        }

        foreach (['pwa_theme_color', 'pwa_bg_color'] as $colorKey) {
            if (array_key_exists($colorKey, $override) && is_string($override[$colorKey])) {
                $base[$colorKey] = self::normalizeHexColor($override[$colorKey], (string)$base[$colorKey]);
            }
        }

        if (!$isGlobalDefault) {
            if (array_key_exists('pwa_icon_file', $override) && is_string($override['pwa_icon_file'])) {
                $base['pwa_icon_file'] = trim($override['pwa_icon_file']);
            }
            if (array_key_exists('pwa_icon_url', $override) && is_string($override['pwa_icon_url'])) {
                $iconUrl = trim($override['pwa_icon_url']);
                if ($iconUrl === '' || self::isValidUrl($iconUrl, true)) {
                    $base['pwa_icon_url'] = $iconUrl;
                }
            }
        }

        if (array_key_exists('custom_footer', $override) && is_string($override['custom_footer'])) {
            $footer = $this->sanitizeSingleLine($override['custom_footer'], 280);
            if (!$isGlobalDefault || $footer !== '') {
                $base['custom_footer'] = $footer;
            }
        }

        return $base;
    }

    private function sanitizeSingleLine(string $value, int $maxLength): string
    {
        $normalized = preg_replace('/[\r\n\t]+/', ' ', $value);
        $trimmed = trim(is_string($normalized) ? $normalized : $value);
        if (function_exists('mb_substr')) {
            return mb_substr($trimmed, 0, $maxLength, 'UTF-8');
        }
        return substr($trimmed, 0, $maxLength);
    }

    /**
     * @param array<string, array<string, mixed>> $records
     */
    private function writeAll(array $records): void
    {
        $this->ensureDirectory($this->dataDir);
        try {
            $json = json_encode(
                $records,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ) . "\n";
        } catch (JsonException $e) {
            throw new RuntimeException('Failed to encode branding configuration as JSON: ' . $e->getMessage(), 0, $e);
        }

        $this->atomicWriteFile($this->getConfigPath(), $json);
    }

    private function ensureDirectory(string $dir): void
    {
        if (is_dir($dir)) {
            return;
        }

        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Failed to create directory: ' . $dir);
        }
    }

    private function atomicWriteFile(string $targetPath, string $contents): void
    {
        $dir = dirname($targetPath);
        $this->ensureDirectory($dir);

        $tmpFile = @tempnam($dir, '.mpp_tmp_');
        if ($tmpFile === false) {
            throw new RuntimeException('Failed to create temporary file in: ' . $dir);
        }

        $written = @file_put_contents($tmpFile, $contents, LOCK_EX);
        if ($written === false || $written !== strlen($contents)) {
            @unlink($tmpFile);
            throw new RuntimeException('Failed to write temporary file: ' . $tmpFile);
        }

        @chmod($tmpFile, 0644);

        if (!@rename($tmpFile, $targetPath)) {
            // Fallback for rare Windows locks where rename over existing target fails.
            if (is_file($targetPath)) {
                @unlink($targetPath);
            }
            if (!@rename($tmpFile, $targetPath)) {
                @unlink($tmpFile);
                throw new RuntimeException('Failed to atomically move file into place: ' . $targetPath);
            }
        }
    }

    private function uploadErrorMessage(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Logo file exceeds the maximum allowed upload size.',
            UPLOAD_ERR_PARTIAL => 'Logo file upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No logo file was selected.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload directory is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Server failed to write uploaded logo file.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension blocked the logo upload.',
            default => 'Logo upload failed with error code ' . $errorCode . '.',
        };
    }
}
