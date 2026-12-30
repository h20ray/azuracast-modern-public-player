<?php

declare(strict_types=1);

namespace Plugin\ModernPublicPlayer;

use App\Entity\Repository\StationRepository;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use Throwable;

final class AdminCustomizerAction
{
    public const string CSRF_NAMESPACE = 'modern_player_admin';

    public const string SESSION_FLASH_KEY = 'mpp_flash';

    public const string ASSETS_BASE = '/play-assets';

    private StationRepository $stationRepo;

    private BrandingStore $store;

    private string $templatesDir;

    public function __construct(
        StationRepository $stationRepo,
        BrandingStore $store,
        ?string $templatesDir = null
    ) {
        $this->stationRepo = $stationRepo;
        $this->store = $store;
        $this->templatesDir = rtrim($templatesDir ?? dirname(__DIR__) . '/templates', "/\\");
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $allStations = $this->fetchStationList();
        if ($allStations === []) {
            $response->getBody()->write('No stations found in AzuraCast.');
            return $response
                ->withStatus(404)
                ->withHeader('Content-Type', 'text/plain; charset=utf-8');
        }

        return $this->renderEditor($request, $response, $allStations[0], $allStations);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function edit(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $station_id = is_string($params['station_id'] ?? null) ? $params['station_id'] : '';
        $stationObj = $this->stationRepo->findByIdentifier($station_id);
        if ($stationObj === null) {
            $response->getBody()->write('Station not found.');
            return $response
                ->withStatus(404)
                ->withHeader('Content-Type', 'text/plain; charset=utf-8');
        }

        $allStations = $this->fetchStationList();
        return $this->renderEditor($request, $response, $stationObj, $allStations);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function save(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $station_id = is_string($params['station_id'] ?? null) ? $params['station_id'] : '';
        $stationObj = $this->stationRepo->findByIdentifier($station_id);
        if ($stationObj === null) {
            return $this->plainError($response, 404, 'Station not found.');
        }

        if (!$this->verifyCsrf($request)) {
            return $this->plainError($response, 403, 'Invalid or missing CSRF token.');
        }

        $body = $request->getParsedBody();
        $data = is_array($body) ? $body : [];
        $shortName = (string)$stationObj->short_name;

        try {
            $payload = [
                'tagline' => (string)($data['tagline'] ?? ''),
                'accent_color' => (string)($data['accent_color'] ?? BrandingStore::DEFAULT_ACCENT_COLOR),
                'theme' => (string)($data['theme'] ?? BrandingStore::DEFAULT_THEME),
                'show_visualizer' => $this->toBool($data['show_visualizer'] ?? false),
                'show_history' => $this->toBool($data['show_history'] ?? false),
                'show_listeners' => $this->toBool($data['show_listeners'] ?? false),
                'show_sleep_timer' => $this->toBool($data['show_sleep_timer'] ?? false),
                'custom_footer' => (string)($data['custom_footer'] ?? ''),
                'socials' => $this->extractSocials($data),
                'pwa_enabled' => $this->toBool($data['pwa_enabled'] ?? false),
                'pwa_name' => (string)($data['pwa_name'] ?? ''),
                'pwa_short_name' => (string)($data['pwa_short_name'] ?? ''),
                'pwa_theme_color' => (string)($data['pwa_theme_color'] ?? BrandingStore::DEFAULT_PWA_COLOR),
                'pwa_bg_color' => (string)($data['pwa_bg_color'] ?? BrandingStore::DEFAULT_PWA_COLOR),
            ];

            if (array_key_exists('logo_url', $data)) {
                $payload['logo_url'] = (string)$data['logo_url'];
            }

            $this->store->saveForStation($shortName, $payload);
            $this->setFlash($request, 'success', 'Player branding saved.');
        } catch (InvalidArgumentException $e) {
            $this->setFlash($request, 'error', $e->getMessage());
        } catch (Throwable $e) {
            $this->setFlash($request, 'error', 'Failed to save branding: ' . $e->getMessage());
        }

        return $this->redirectToStation($response, $shortName);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function uploadLogo(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $station_id = is_string($params['station_id'] ?? null) ? $params['station_id'] : '';
        $stationObj = $this->stationRepo->findByIdentifier($station_id);
        if ($stationObj === null) {
            return $this->plainError($response, 404, 'Station not found.');
        }

        if (!$this->verifyCsrf($request)) {
            return $this->plainError($response, 403, 'Invalid or missing CSRF token.');
        }

        $shortName = (string)$stationObj->short_name;
        $files = $request->getUploadedFiles();
        $logoFile = $files['logo'] ?? null;

        if (!$logoFile instanceof UploadedFileInterface) {
            $this->setFlash($request, 'error', 'Please select a logo image to upload.');
            return $this->redirectToStation($response, $shortName);
        }

        try {
            $this->store->saveUploadedLogo($shortName, $logoFile);
            $this->setFlash($request, 'success', 'Station logo uploaded.');
        } catch (InvalidArgumentException $e) {
            $this->setFlash($request, 'error', $e->getMessage());
        } catch (Throwable $e) {
            $this->setFlash($request, 'error', 'Failed to upload logo: ' . $e->getMessage());
        }

        return $this->redirectToStation($response, $shortName);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function deleteLogo(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $station_id = is_string($params['station_id'] ?? null) ? $params['station_id'] : '';
        $stationObj = $this->stationRepo->findByIdentifier($station_id);
        if ($stationObj === null) {
            return $this->plainError($response, 404, 'Station not found.');
        }

        if (!$this->verifyCsrf($request)) {
            return $this->plainError($response, 403, 'Invalid or missing CSRF token.');
        }

        $shortName = (string)$stationObj->short_name;
        try {
            $this->store->deleteLogo($shortName);
            $this->setFlash($request, 'success', 'Uploaded logo removed.');
        } catch (Throwable $e) {
            $this->setFlash($request, 'error', 'Failed to remove logo: ' . $e->getMessage());
        }

        return $this->redirectToStation($response, $shortName);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function uploadPwaIcon(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $station_id = is_string($params['station_id'] ?? null) ? $params['station_id'] : '';
        $stationObj = $this->stationRepo->findByIdentifier($station_id);
        if ($stationObj === null) {
            return $this->plainError($response, 404, 'Station not found.');
        }

        if (!$this->verifyCsrf($request)) {
            return $this->plainError($response, 403, 'Invalid or missing CSRF token.');
        }

        $shortName = (string)$stationObj->short_name;
        $files = $request->getUploadedFiles();
        $iconFile = $files['pwa_icon'] ?? null;

        if (!$iconFile instanceof UploadedFileInterface) {
            $this->setFlash($request, 'error', 'Please select an app icon image to upload.');
            return $this->redirectToStation($response, $shortName);
        }

        try {
            $result = $this->store->saveUploadedPwaIcon($shortName, $iconFile);
            $msg = $result['rasterized']
                ? 'App icon uploaded and resized to 192×192 and 512×512 PNG.'
                : 'SVG app icon uploaded. PNG icon routes continue serving the generated monogram badge.';
            $this->setFlash($request, 'success', $msg);
        } catch (InvalidArgumentException $e) {
            $this->setFlash($request, 'error', $e->getMessage());
        } catch (Throwable $e) {
            $this->setFlash($request, 'error', 'Failed to upload app icon: ' . $e->getMessage());
        }

        return $this->redirectToStation($response, $shortName);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function deletePwaIcon(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $station_id = is_string($params['station_id'] ?? null) ? $params['station_id'] : '';
        $stationObj = $this->stationRepo->findByIdentifier($station_id);
        if ($stationObj === null) {
            return $this->plainError($response, 404, 'Station not found.');
        }

        if (!$this->verifyCsrf($request)) {
            return $this->plainError($response, 403, 'Invalid or missing CSRF token.');
        }

        $shortName = (string)$stationObj->short_name;
        try {
            $this->store->deletePwaIcon($shortName);
            $this->setFlash($request, 'success', 'Custom app icon removed.');
        } catch (Throwable $e) {
            $this->setFlash($request, 'error', 'Failed to remove app icon: ' . $e->getMessage());
        }

        return $this->redirectToStation($response, $shortName);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function reset(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        $station_id = is_string($params['station_id'] ?? null) ? $params['station_id'] : '';
        $stationObj = $this->stationRepo->findByIdentifier($station_id);
        if ($stationObj === null) {
            return $this->plainError($response, 404, 'Station not found.');
        }

        if (!$this->verifyCsrf($request)) {
            return $this->plainError($response, 403, 'Invalid or missing CSRF token.');
        }

        $shortName = (string)$stationObj->short_name;
        try {
            $this->store->resetStation($shortName);
            $this->setFlash($request, 'success', 'Station branding reset to defaults.');
        } catch (Throwable $e) {
            $this->setFlash($request, 'error', 'Failed to reset branding: ' . $e->getMessage());
        }

        return $this->redirectToStation($response, $shortName);
    }

    public static function buildEmbedSnippet(string $embedUrl, string $stationName): string
    {
        return sprintf(
            '<iframe src="%s" title="%s" style="width:100%%;min-height:140px;border:0;border-radius:16px;overflow:hidden;" allow="autoplay" loading="lazy"></iframe>',
            htmlspecialchars($embedUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($stationName . ' Live Player', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        );
    }

    /**
     * @param list<object> $allStations
     */
    private function renderEditor(
        ServerRequestInterface $request,
        ResponseInterface $response,
        object $selectedObj,
        array $allStations
    ): ResponseInterface {
        $baseUrl = $this->resolveBaseUrl($request);
        $stations = [];

        foreach ($allStations as $st) {
            $stShort = (string)$st->short_name;
            $stName = (string)$st->name;
            $stDesc = (string)($st->description ?? '');
            $stBranding = $this->store->getForStation($stShort, $stName, $stDesc);

            $stations[] = [
                'id' => (int)$st->id,
                'name' => $stName,
                'short_name' => $stShort,
                'is_public' => (bool)($st->enable_public_page ?? false),
                'has_custom' => $this->store->hasCustom($stShort),
                'logo_url' => $stBranding['logo_url'],
            ];
        }

        $shortName = (string)$selectedObj->short_name;
        $stationName = (string)$selectedObj->name;
        $stationDesc = (string)($selectedObj->description ?? '');

        $selectedStation = [
            'id' => (int)$selectedObj->id,
            'name' => $stationName,
            'short_name' => $shortName,
            'description' => $stationDesc,
            'is_public' => (bool)($selectedObj->enable_public_page ?? false),
        ];

        $branding = $this->store->getForStation($shortName, $stationName, $stationDesc);
        $csrfToken = $request->getCsrf()->generate(self::CSRF_NAMESPACE);
        $flash = $this->popFlash($request);

        $encodedShort = rawurlencode($shortName);
        $embedUrl = $baseUrl . '/play/' . $encodedShort . '/embed';
        $pwaVersion = $this->store->getPwaIconVersion($shortName);
        $pwaVersionQuery = $pwaVersion > 0 ? '?v=' . $pwaVersion : '';

        $urls = [
            'save' => '/play-admin/' . $encodedShort . '/save',
            'upload_logo' => '/play-admin/' . $encodedShort . '/logo',
            'delete_logo' => '/play-admin/' . $encodedShort . '/logo/delete',
            'upload_pwa_icon' => '/play-admin/' . $encodedShort . '/pwa-icon',
            'delete_pwa_icon' => '/play-admin/' . $encodedShort . '/pwa-icon/delete',
            'reset' => '/play-admin/' . $encodedShort . '/reset',
            'player' => '/play/' . $encodedShort,
            'embed' => '/play/' . $encodedShort . '/embed',
            'manifest' => '/play/' . $encodedShort . '/manifest.webmanifest',
            'pwa_icon_192' => '/play/' . $encodedShort . '/icon-192.png' . $pwaVersionQuery,
            'pwa_icon_512' => '/play/' . $encodedShort . '/icon-512.png' . $pwaVersionQuery,
            'dashboard' => '/admin',
            'switch_base' => '/play-admin/',
        ];

        $embedSnippet = self::buildEmbedSnippet($embedUrl, $branding['station_name']);

        $html = $this->renderTemplate($this->templatesDir . DIRECTORY_SEPARATOR . 'admin.php', [
            'stations' => $stations,
            'selectedStation' => $selectedStation,
            'branding' => $branding,
            'csrfToken' => $csrfToken,
            'flash' => $flash,
            'urls' => $urls,
            'assetsBase' => self::ASSETS_BASE,
            'embedSnippet' => $embedSnippet,
        ]);

        $response->getBody()->write($html);

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'no-store, private');
    }

    /**
     * @return list<object>
     */
    private function fetchStationList(): array
    {
        $raw = $this->stationRepo->fetchAll();
        if (!is_iterable($raw)) {
            return [];
        }

        $stations = [];
        foreach ($raw as $station) {
            if (is_object($station)) {
                $stations[] = $station;
            }
        }

        return $stations;
    }

    private function verifyCsrf(ServerRequestInterface $request): bool
    {
        $body = $request->getParsedBody();
        $token = is_array($body) ? (string)($body['csrf'] ?? '') : '';
        if ($token === '') {
            return false;
        }

        try {
            $request->getCsrf()->verify($token, self::CSRF_NAMESPACE);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function extractSocials(array $data): array
    {
        $socials = [];
        $nested = isset($data['socials']) && is_array($data['socials']) ? $data['socials'] : [];

        foreach (BrandingStore::SOCIAL_KEYS as $key) {
            if (array_key_exists($key, $nested)) {
                $socials[$key] = (string)$nested[$key];
            } elseif (array_key_exists('social_' . $key, $data)) {
                $socials[$key] = (string)$data['social_' . $key];
            } else {
                $socials[$key] = '';
            }
        }

        return $socials;
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value !== 0;
        }

        return in_array(strtolower(trim((string)$value)), ['1', 'true', 'on', 'yes'], true);
    }

    private function setFlash(ServerRequestInterface $request, string $type, string $message): void
    {
        $session = $request->getSession();
        $session->set(self::SESSION_FLASH_KEY, [
            'type' => $type === 'success' ? 'success' : 'error',
            'message' => $message,
        ]);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function popFlash(ServerRequestInterface $request): ?array
    {
        $session = $request->getSession();
        $flash = $session->get(self::SESSION_FLASH_KEY);
        if ($flash !== null) {
            $session->unset(self::SESSION_FLASH_KEY);
        }

        if (
            is_array($flash)
            && isset($flash['type'], $flash['message'])
            && is_string($flash['type'])
            && is_string($flash['message'])
        ) {
            return [
                'type' => $flash['type'] === 'success' ? 'success' : 'error',
                'message' => $flash['message'],
            ];
        }

        return null;
    }

    private function redirectToStation(ResponseInterface $response, string $shortName): ResponseInterface
    {
        return $response
            ->withStatus(302)
            ->withHeader('Location', '/play-admin/' . rawurlencode($shortName))
            ->withHeader('Cache-Control', 'no-store, private');
    }

    private function plainError(ResponseInterface $response, int $status, string $message): ResponseInterface
    {
        $response->getBody()->write($message);

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'no-store, private');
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
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
