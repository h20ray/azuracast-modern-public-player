<?php

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Minimal PSR & AzuraCast 0.24.x stubs (loaded only when vendor/ is absent)
// ---------------------------------------------------------------------------

namespace Psr\Http\Message {
    if (!interface_exists(StreamInterface::class)) {
        interface StreamInterface
        {
            public function __toString(): string;
            public function write(string $string): int;
            public function read(int $length): string;
            public function getContents(): string;
            public function isSeekable(): bool;
            public function rewind(): void;
        }
    }

    if (!interface_exists(UriInterface::class)) {
        interface UriInterface
        {
            public function getScheme(): string;
            public function getHost(): string;
            public function getPort(): ?int;
            public function getPath(): string;
        }
    }

    if (!interface_exists(MessageInterface::class)) {
        interface MessageInterface
        {
            public function getBody(): StreamInterface;
            public function getHeaderLine(string $name): string;
            public function withHeader(string $name, string|array $value): static;
        }
    }

    if (!interface_exists(ResponseInterface::class)) {
        interface ResponseInterface extends MessageInterface
        {
            public function getStatusCode(): int;
            public function withStatus(int $code, string $reasonPhrase = ''): static;
        }
    }

    if (!interface_exists(ServerRequestInterface::class)) {
        interface ServerRequestInterface extends MessageInterface
        {
            public function getUri(): UriInterface;
            public function getQueryParams(): array;
            public function getParsedBody(): null|array|object;
            public function getUploadedFiles(): array;
        }
    }

    if (!interface_exists(UploadedFileInterface::class)) {
        interface UploadedFileInterface
        {
            public function getStream(): StreamInterface;
            public function getSize(): ?int;
            public function getError(): int;
            public function getClientFilename(): ?string;
            public function getClientMediaType(): ?string;
        }
    }
}

namespace Psr\Container {
    if (!interface_exists(ContainerInterface::class)) {
        interface ContainerInterface
        {
            public function get(string $id): mixed;
            public function has(string $id): bool;
        }
    }
}

namespace Slim\Interfaces {
    if (!interface_exists(RouteInterface::class)) {
        interface RouteInterface
        {
            public function setName(string $name): static;
        }
    }

    if (!interface_exists(RouteGroupInterface::class)) {
        interface RouteGroupInterface
        {
            public function add(mixed $middleware): static;
        }
    }

    if (!interface_exists(RouteCollectorProxyInterface::class)) {
        interface RouteCollectorProxyInterface
        {
            public function get(string $pattern, mixed $callable): RouteInterface;
            public function post(string $pattern, mixed $callable): RouteInterface;
            public function group(string $pattern, callable $callable): RouteGroupInterface;
        }
    }
}

namespace App\Enums {
    if (!enum_exists(GlobalPermissions::class)) {
        enum GlobalPermissions: string
        {
            case Settings = 'administer settings';
        }
    }

    if (!enum_exists(StreamFormats::class)) {
        enum StreamFormats: string
        {
            case Mp3 = 'mp3';
            case Aac = 'aac';
            case Ogg = 'ogg';
        }
    }
}

namespace App\Entity\Repository {
    if (!class_exists(StationRepository::class)) {
        class StationRepository
        {
            /** @var list<object> */
            public array $stations = [];

            public function findByIdentifier(string $identifier): ?object
            {
                foreach ($this->stations as $station) {
                    if ((string)$station->id === $identifier || (string)$station->short_name === $identifier) {
                        return $station;
                    }
                }
                return null;
            }

            /** @return list<object> */
            public function fetchAll(): array
            {
                return $this->stations;
            }
        }
    }
}

namespace App\Middleware\Auth {
    if (!class_exists(PublicAuth::class)) {
        class PublicAuth {}
    }
    if (!class_exists(StandardAuth::class)) {
        class StandardAuth {}
    }
}

namespace App\Middleware {
    if (!class_exists(GetStation::class)) {
        class GetStation {}
    }
    if (!class_exists(InjectSession::class)) {
        class InjectSession {}
    }
    if (!class_exists(RequireLogin::class)) {
        class RequireLogin {}
    }
    if (!class_exists(StationPublicPage::class)) {
        class StationPublicPage {}
    }
    if (!class_exists(Permissions::class)) {
        class Permissions
        {
            public function __construct(public mixed $action, public bool $useStation = false) {}
        }
    }
}

namespace App\View {
    if (!class_exists(GlobalSections::class)) {
        class GlobalSections
        {
            /** @var array<string, string> */
            private array $sections = [];

            public function get(string $name, ?string $default = null): ?string
            {
                return $this->sections[$name] ?? $default;
            }

            public function append(string $name, string $content): void
            {
                $this->sections[$name] = ($this->sections[$name] ?? '') . $content;
            }
        }
    }
}

namespace App {
    if (!interface_exists(CallableEventDispatcherInterface::class)) {
        interface CallableEventDispatcherInterface
        {
            public function addCallableListener(string $event, string|callable $listener, int $priority = 0): void;
        }
    }

    if (!class_exists(View::class)) {
        class View
        {
            public function __construct(private \App\View\GlobalSections $sections = new \App\View\GlobalSections()) {}

            public function getSections(): \App\View\GlobalSections
            {
                return $this->sections;
            }
        }
    }
}

namespace App\Event {
    if (!class_exists(BuildRoutes::class)) {
        class BuildRoutes
        {
            public function __construct(private object $app) {}

            public function getApp(): object
            {
                return $this->app;
            }
        }
    }

    if (!class_exists(BuildView::class)) {
        class BuildView
        {
            public function __construct(private \App\View $view) {}

            public function getView(): \App\View
            {
                return $this->view;
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Test harness & fakes
// ---------------------------------------------------------------------------

namespace TestHarness {
    use App\CallableEventDispatcherInterface;
    use App\Entity\Repository\StationRepository;
    use App\Enums\StreamFormats;
    use Psr\Http\Message\ResponseInterface;
    use Psr\Http\Message\ServerRequestInterface;
    use Psr\Http\Message\StreamInterface;
    use Psr\Http\Message\UploadedFileInterface;
    use Psr\Http\Message\UriInterface;
    use RuntimeException;
    use Slim\Interfaces\RouteCollectorProxyInterface;
    use Slim\Interfaces\RouteGroupInterface;
    use Slim\Interfaces\RouteInterface;

    final class MemoryStream implements StreamInterface
    {
        private int $pos = 0;

        public function __construct(private string $buffer = '') {}

        public function __toString(): string
        {
            return $this->buffer;
        }

        public function write(string $string): int
        {
            $this->buffer .= $string;
            return strlen($string);
        }

        public function read(int $length): string
        {
            $chunk = substr($this->buffer, $this->pos, $length);
            $this->pos += strlen($chunk);
            return $chunk;
        }

        public function getContents(): string
        {
            return $this->buffer;
        }

        public function isSeekable(): bool
        {
            return true;
        }

        public function rewind(): void
        {
            $this->pos = 0;
        }
    }

    final class FakeUri implements UriInterface
    {
        public function __construct(
            private string $scheme = 'https',
            private string $host = 'radio.example.test',
            private ?int $port = null,
            private string $path = '/'
        ) {}

        public function getScheme(): string { return $this->scheme; }
        public function getHost(): string { return $this->host; }
        public function getPort(): ?int { return $this->port; }
        public function getPath(): string { return $this->path; }
    }

    final class FakeResponse implements ResponseInterface
    {
        private int $status = 200;
        /** @var array<string, string> */
        private array $headers = [];
        private MemoryStream $body;

        public function __construct()
        {
            $this->body = new MemoryStream();
        }

        public function getStatusCode(): int { return $this->status; }

        public function withStatus(int $code, string $reasonPhrase = ''): static
        {
            $clone = clone $this;
            $clone->status = $code;
            return $clone;
        }

        public function getBody(): StreamInterface { return $this->body; }

        public function getHeaderLine(string $name): string
        {
            return $this->headers[strtolower($name)] ?? '';
        }

        public function withHeader(string $name, string|array $value): static
        {
            $clone = clone $this;
            $clone->headers[strtolower($name)] = is_array($value) ? implode(', ', $value) : $value;
            return $clone;
        }
    }

    final class FakeCsrf
    {
        public function __construct(private string $validToken = 'AbCdEf1234') {}

        public function generate(string $namespace = 'general'): string
        {
            return $this->validToken;
        }

        public function verify(string $key, string $namespace = 'general'): void
        {
            if ($key === '' || strlen($key) !== 10 || !hash_equals($this->validToken, $key)) {
                throw new RuntimeException('Invalid CSRF token');
            }
        }
    }

    final class FakeSession
    {
        /** @var array<string, mixed> */
        private array $data = [];

        public function set(string $name, mixed $value): void { $this->data[$name] = $value; }
        public function get(string $name, mixed $default = null): mixed { return $this->data[$name] ?? $default; }
        public function unset(string $name): void { unset($this->data[$name]); }
    }

    final class FakeRequest implements ServerRequestInterface
    {
        private MemoryStream $body;
        private FakeUri $uri;

        /**
         * @param array<string, string> $headers
         * @param array<string, mixed> $query
         * @param array<string, mixed>|null $parsedBody
         * @param array<string, UploadedFileInterface> $files
         */
        public function __construct(
            private ?object $station = null,
            private array $headers = [],
            private array $query = [],
            private ?array $parsedBody = null,
            private array $files = [],
            private ?FakeCsrf $csrf = null,
            private ?FakeSession $session = null,
            ?FakeUri $uri = null
        ) {
            $this->body = new MemoryStream();
            $this->uri = $uri ?? new FakeUri();
            $this->csrf ??= new FakeCsrf();
            $this->session ??= new FakeSession();
        }

        public function getBody(): StreamInterface { return $this->body; }
        public function getUri(): UriInterface { return $this->uri; }
        public function getQueryParams(): array { return $this->query; }
        public function getParsedBody(): null|array|object { return $this->parsedBody; }
        public function getUploadedFiles(): array { return $this->files; }
        public function getStation(): object { return $this->station; }
        public function getCsrf(): FakeCsrf { return $this->csrf; }
        public function getSession(): FakeSession { return $this->session; }

        public function getHeaderLine(string $name): string
        {
            foreach ($this->headers as $k => $v) {
                if (strtolower($k) === strtolower($name)) {
                    return $v;
                }
            }
            return '';
        }

        public function withHeader(string $name, string|array $value): static
        {
            $clone = clone $this;
            $clone->headers[$name] = is_array($value) ? implode(', ', $value) : $value;
            return $clone;
        }
    }

    final class FakeUploadedFile implements UploadedFileInterface
    {
        private MemoryStream $stream;

        public function __construct(
            string $contents,
            private string $clientFilename = 'logo.png',
            private string $mediaType = 'image/png',
            private int $error = UPLOAD_ERR_OK,
            private ?int $size = null
        ) {
            $this->stream = new MemoryStream($contents);
            $this->size ??= strlen($contents);
        }

        public function getStream(): StreamInterface { return $this->stream; }
        public function getSize(): ?int { return $this->size; }
        public function getError(): int { return $this->error; }
        public function getClientFilename(): ?string { return $this->clientFilename; }
        public function getClientMediaType(): ?string { return $this->mediaType; }
    }

    final class FakeRoute implements RouteInterface
    {
        public string $name = '';
        public function __construct(public string $method, public string $pattern, public mixed $handler) {}
        public function setName(string $name): static { $this->name = $name; return $this; }
    }

    final class FakeGroup implements RouteGroupInterface
    {
        /** @var list<mixed> */
        public array $middleware = [];
        /** @var list<FakeRoute> */
        public array $routes = [];
        public function __construct(public string $prefix) {}
        public function add(mixed $middleware): static { $this->middleware[] = $middleware; return $this; }
    }

    final class FakeApp implements RouteCollectorProxyInterface
    {
        /** @var list<FakeRoute> */
        public array $routes = [];
        /** @var list<FakeGroup> */
        public array $groups = [];

        public function get(string $pattern, mixed $callable): RouteInterface
        {
            $route = new FakeRoute('GET', $pattern, $callable);
            $this->routes[] = $route;
            return $route;
        }

        public function post(string $pattern, mixed $callable): RouteInterface
        {
            $route = new FakeRoute('POST', $pattern, $callable);
            $this->routes[] = $route;
            return $route;
        }

        public function group(string $pattern, callable $callable): RouteGroupInterface
        {
            $group = new FakeGroup($pattern);
            $proxy = new class($pattern, $group) implements RouteCollectorProxyInterface {
                public function __construct(private string $prefix, private FakeGroup $group) {}
                public function get(string $pattern, mixed $callable): RouteInterface
                {
                    $route = new FakeRoute('GET', $this->prefix . $pattern, $callable);
                    $this->group->routes[] = $route;
                    return $route;
                }
                public function post(string $pattern, mixed $callable): RouteInterface
                {
                    $route = new FakeRoute('POST', $this->prefix . $pattern, $callable);
                    $this->group->routes[] = $route;
                    return $route;
                }
                public function group(string $pattern, callable $callable): RouteGroupInterface
                {
                    return $this->group;
                }
            };
            $callable($proxy);
            $this->groups[] = $group;
            return $group;
        }
    }

    final class FakeDispatcher implements CallableEventDispatcherInterface
    {
        /** @var list<array{event: string, listener: string|callable, priority: int}> */
        public array $listeners = [];

        public function addCallableListener(string $event, string|callable $listener, int $priority = 0): void
        {
            $this->listeners[] = ['event' => $event, 'listener' => $listener, 'priority' => $priority];
        }
    }

    function makeStation(
        int $id = 1,
        string $shortName = 'demo_radio',
        string $name = 'Demo Radio',
        string $description = '24/7 Test Stream',
        bool $isPublic = true,
        array $mounts = []
    ): object {
        if ($mounts === []) {
            $mounts = [
                (object)[
                    'name' => '/low.aac',
                    'display_name' => 'Mobile AAC 64k',
                    'is_visible_on_public_pages' => true,
                    'is_default' => false,
                    'autodj_format' => StreamFormats::Aac,
                    'autodj_bitrate' => 64,
                    'custom_listen_url' => '',
                ],
                (object)[
                    'name' => '/radio.mp3',
                    'display_name' => 'HD MP3 128k',
                    'is_visible_on_public_pages' => true,
                    'is_default' => true,
                    'autodj_format' => StreamFormats::Mp3,
                    'autodj_bitrate' => 128,
                    'custom_listen_url' => '',
                ],
                (object)[
                    'name' => '/secret.mp3',
                    'display_name' => 'Hidden Mount',
                    'is_visible_on_public_pages' => false,
                    'is_default' => false,
                    'autodj_format' => StreamFormats::Mp3,
                    'autodj_bitrate' => 320,
                    'custom_listen_url' => '',
                ],
            ];
        }

        return (object)[
            'id' => $id,
            'short_name' => $shortName,
            'name' => $name,
            'description' => $description,
            'enable_public_page' => $isPublic,
            'mounts' => $mounts,
        ];
    }

    function makeStationRepo(array $stations): StationRepository
    {
        $repo = new StationRepository();
        $repo->stations = $stations;
        return $repo;
    }
}

// ---------------------------------------------------------------------------
// Global test runner
// ---------------------------------------------------------------------------

namespace {
    use App\Enums\GlobalPermissions;
    use App\Event\BuildRoutes;
    use App\Event\BuildView;
    use App\Middleware\Auth\PublicAuth;
    use App\Middleware\Auth\StandardAuth;
    use App\Middleware\GetStation;
    use App\Middleware\InjectSession;
    use App\Middleware\Permissions;
    use App\Middleware\RequireLogin;
    use App\Middleware\StationPublicPage;
    use App\View;
    use Plugin\ModernPublicPlayer\AdminCustomizerAction;
    use Plugin\ModernPublicPlayer\AssetAction;
    use Plugin\ModernPublicPlayer\BrandingStore;
    use Plugin\ModernPublicPlayer\PlayerPageAction;
    use Plugin\ModernPublicPlayer\PwaAction;
    use Plugin\ModernPublicPlayer\RouteRegistrar;
    use Plugin\ModernPublicPlayer\ViewHookListener;
    use TestHarness\FakeApp;
    use TestHarness\FakeCsrf;
    use TestHarness\FakeDispatcher;
    use TestHarness\FakeRequest;
    use TestHarness\FakeResponse;
    use TestHarness\FakeSession;
    use TestHarness\FakeUploadedFile;

    $root = dirname(__DIR__);
    $passed = 0;
    $failed = 0;

    $assert = static function (bool $cond, string $label) use (&$passed, &$failed): void {
        if ($cond) {
            $passed++;
        } else {
            $failed++;
            fwrite(STDERR, "FAIL: {$label}\n");
        }
    };

    $assertSame = static function (mixed $expected, mixed $actual, string $label) use ($assert): void {
        if ($expected === $actual) {
            $assert(true, $label);
        } else {
            fwrite(STDERR, "  expected: " . var_export($expected, true) . "\n");
            fwrite(STDERR, "  actual:   " . var_export($actual, true) . "\n");
            $assert(false, $label);
        }
    };

    $assertThrows = static function (callable $fn, string $expectedClass, string $label) use ($assert): void {
        try {
            $fn();
            $assert(false, "{$label} (did not throw {$expectedClass})");
        } catch (\Throwable $e) {
            $assert($e instanceof $expectedClass, "{$label} (got " . $e::class . ': ' . $e->getMessage() . ')');
        }
    };

    $removeTree = static function (string $dir) use (&$removeTree): void {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if (is_array($items)) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $path = $dir . DIRECTORY_SEPARATOR . $item;
                if (is_dir($path)) {
                    $removeTree($path);
                } else {
                    @unlink($path);
                }
            }
        }
        @rmdir($dir);
    };

    $tmpBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mpp_test_' . bin2hex(random_bytes(4));
    $dataDir = $tmpBase . DIRECTORY_SEPARATOR . 'data';
    $assetsDir = $tmpBase . DIRECTORY_SEPARATOR . 'assets';
    $tplDir = $tmpBase . DIRECTORY_SEPARATOR . 'templates';
    mkdir($dataDir, 0755, true);
    mkdir($assetsDir, 0755, true);
    mkdir($tplDir, 0755, true);

    register_shutdown_function(static function () use ($removeTree, $tmpBase): void {
        $removeTree($tmpBase);
    });

    // Fixture assets & minimal templates (so tests don't depend on frontend files).
    file_put_contents($assetsDir . '/player.css', ':root { --accent: #e8a849; }');
    file_put_contents($assetsDir . '/player.js', 'console.log("player");');
    file_put_contents($assetsDir . '/admin.css', '.admin { display: grid; }');
    file_put_contents($assetsDir . '/admin.js', 'console.log("admin");');
    file_put_contents($assetsDir . '/panel-nav.js', 'console.log("panel-nav");');
    file_put_contents($assetsDir . '/secret.php', '<?php echo "nope";');

    file_put_contents($tplDir . '/player.php', '<?php echo "PLAYER|" . ($embed ? "1" : "0") . "|" . $station["short_name"] . "|" . $bootstrapJson;');
    file_put_contents($tplDir . '/embed.php', '<?php echo "EMBED|" . ($embed ? "1" : "0") . "|" . $station["short_name"] . "|" . $bootstrapJson;');
    file_put_contents($tplDir . '/admin.php', '<?php echo json_encode(["stations" => $stations, "selected" => $selectedStation, "branding" => $branding, "csrf" => $csrfToken, "flash" => $flash, "urls" => $urls, "assetsBase" => $assetsBase, "embedSnippet" => $embedSnippet]);');

    // Valid 1x1 transparent PNG bytes.
    $validPng = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
        true
    );
    // Valid clean SVG bytes.
    $validSvg = '<?xml version="1.0" encoding="UTF-8"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4" fill="#e8a849"/></svg>';
    // Valid minimal 1x1 JPEG bytes.
    $validJpg = base64_decode(
        '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=',
        true
    );

    // -----------------------------------------------------------------------
    // 1. services.php autoloader + events.php registration
    // -----------------------------------------------------------------------
    $services = require $root . '/services.php';
    $assert(is_array($services), 'services.php returns DI array');
    $assert(isset($services[BrandingStore::class]), 'services.php registers BrandingStore');
    $assert(isset($services[AssetAction::class]), 'services.php registers AssetAction');
    $assert(isset($services[PlayerPageAction::class]), 'services.php registers PlayerPageAction');
    $assert(isset($services[PwaAction::class]), 'services.php registers PwaAction');
    $assert(isset($services[AdminCustomizerAction::class]), 'services.php registers AdminCustomizerAction');
    $assert(isset($services[RouteRegistrar::class]), 'services.php registers RouteRegistrar');
    $assert(isset($services[ViewHookListener::class]), 'services.php registers ViewHookListener');

    $registerEvents = require $root . '/events.php';
    $dispatcher = new FakeDispatcher();
    $registerEvents($dispatcher);
    $assertSame(2, count($dispatcher->listeners), 'events.php registers two listeners');
    $assertSame(BuildRoutes::class, $dispatcher->listeners[0]['event'], 'events.php listens to BuildRoutes');
    $assertSame(RouteRegistrar::class, $dispatcher->listeners[0]['listener'], 'events.php uses RouteRegistrar');
    $assertSame(BuildView::class, $dispatcher->listeners[1]['event'], 'events.php listens to BuildView');
    $assertSame(ViewHookListener::class, $dispatcher->listeners[1]['listener'], 'events.php uses ViewHookListener');

    // -----------------------------------------------------------------------
    // 2. BrandingStore: defaults, merge, atomic save, reset, validation
    // -----------------------------------------------------------------------
    $store = new BrandingStore($dataDir);
    $defaults = $store->getForStation('demo_radio', 'Demo Radio', 'Station desc fallback');
    $assertSame('Demo Radio', $defaults['station_name'], 'default station_name');
    $assertSame('demo_radio', $defaults['short_name'], 'default short_name');
    $assertSame('Station desc fallback', $defaults['tagline'], 'default tagline falls back to description');
    $assertSame('#e8a849', $defaults['accent_color'], 'default accent_color is warm studio amber');
    $assertSame('dark', $defaults['theme'], 'default theme');
    $assertSame(true, $defaults['show_visualizer'], 'default show_visualizer');
    $assertSame(true, $defaults['show_history'], 'default show_history');
    $assertSame(true, $defaults['show_listeners'], 'default show_listeners');
    $assertSame(true, $defaults['show_sleep_timer'], 'default show_sleep_timer');
    $assertSame(BrandingStore::SOCIAL_KEYS, array_keys($defaults['socials']), 'default socials keys match contract');
    $assertSame('', $defaults['logo_url'], 'default logo_url empty');
    $assertSame('', $defaults['logo_file'], 'default logo_file empty');
    $assertSame('', $defaults['custom_footer'], 'default custom_footer empty');
    $assertSame(true, $defaults['pwa_enabled'], 'default pwa_enabled');
    $assertSame('', $defaults['pwa_name'], 'default pwa_name empty');
    $assertSame('', $defaults['pwa_short_name'], 'default pwa_short_name empty');
    $assertSame('#0b0c10', $defaults['pwa_theme_color'], 'default pwa_theme_color');
    $assertSame('#0b0c10', $defaults['pwa_bg_color'], 'default pwa_bg_color');
    $assertSame('', $defaults['pwa_icon_file'], 'default pwa_icon_file empty');
    $assertSame('/play/demo_radio/icon-192.png', $defaults['pwa_icon_url'], 'default pwa_icon_url falls back to station route');

    // _default merge
    $store->saveDefaults([
        'tagline' => '',
        'accent_color' => '#10B981',
        'theme' => 'light',
        'show_sleep_timer' => false,
        'socials' => ['website' => 'https://example.org'],
        'custom_footer' => 'Powered by Demo',
    ]);
    $mergedDefault = $store->getForStation('demo_radio', 'Demo Radio', 'Station desc fallback');
    $assertSame('Station desc fallback', $mergedDefault['tagline'], 'blank _default tagline keeps station description');
    $assertSame('#10b981', $mergedDefault['accent_color'], '_default accent_color lowercased and applied');
    $assertSame('light', $mergedDefault['theme'], '_default theme applied');
    $assertSame(false, $mergedDefault['show_sleep_timer'], '_default show_sleep_timer applied');
    $assertSame('https://example.org', $mergedDefault['socials']['website'], '_default social applied');
    $assertSame('Powered by Demo', $mergedDefault['custom_footer'], '_default footer applied');

    // Per-station override + atomic save check (no leftover temp files)
    $store->saveForStation('demo_radio', [
        'tagline' => 'Hits All Day',
        'accent_color' => '#F43F5E',
        'theme' => 'auto',
        'show_history' => false,
        'logo_url' => 'https://cdn.example.org/logo.png',
        'socials' => ['whatsapp' => 'https://wa.me/6281234567890', 'instagram' => 'https://instagram.com/demo'],
        'custom_footer' => '© 2026 Demo Radio',
    ]);
    $custom = $store->getForStation('demo_radio', 'Demo Radio', 'Station desc fallback');
    $assertSame('Hits All Day', $custom['tagline'], 'station tagline overrides default');
    $assertSame('#f43f5e', $custom['accent_color'], 'station accent_color overrides default');
    $assertSame('auto', $custom['theme'], 'station theme overrides default');
    $assertSame(false, $custom['show_history'], 'station show_history overrides default');
    $assertSame(false, $custom['show_sleep_timer'], 'station inherits _default show_sleep_timer');
    $assertSame('https://wa.me/6281234567890', $custom['socials']['whatsapp'], 'whatsapp wa.me URL allowed');
    $assertSame('https://example.org', $custom['socials']['website'], 'station inherits _default website');
    $assert($store->hasCustom('demo_radio'), 'hasCustom returns true');

    $leftoverTmp = glob($dataDir . '/.mpp_tmp_*') ?: [];
    $assertSame([], $leftoverTmp, 'atomic save leaves no temporary files behind');

    // Validation tests
    $assert(BrandingStore::isValidHexColor('#e8a849'), 'valid lowercase hex');
    $assert(BrandingStore::isValidHexColor('#AABBCC'), 'valid uppercase hex');
    $assert(!BrandingStore::isValidHexColor('#fff'), 'reject 3-digit hex');
    $assert(!BrandingStore::isValidHexColor('red'), 'reject named color');
    $assert(!BrandingStore::isValidHexColor('#12345g'), 'reject non-hex chars');
    $assert(!BrandingStore::isValidHexColor('#e8a849;background:url(x)'), 'reject CSS injection hex');

    $assert(BrandingStore::isValidUrl('https://example.com/a.png', true), 'valid https url');
    $assert(BrandingStore::isValidUrl('http://example.com/a.png', true), 'valid http url');
    $assert(BrandingStore::isValidUrl('/play-uploads/logos/demo.png', true), 'valid root-relative url');
    $assert(!BrandingStore::isValidUrl('/play-uploads/logos/demo.png', false), 'reject relative url when disabled');
    $assert(!BrandingStore::isValidUrl('//evil.example/a.png', true), 'reject protocol-relative url');
    $assert(!BrandingStore::isValidUrl('javascript:alert(1)', true), 'reject javascript: scheme');
    $assert(!BrandingStore::isValidUrl('data:image/svg+xml,<svg/>', true), 'reject data: scheme');
    $assert(!BrandingStore::isValidUrl('ftp://example.com/a.png', true), 'reject ftp: scheme');

    $assertSame('evilstation', BrandingStore::sanitizeShortName('../Evil Station!'), 'sanitizeShortName strips traversal/invalid');

    $assertThrows(
        static fn () => $store->saveForStation('demo_radio', ['accent_color' => 'blue']),
        \InvalidArgumentException::class,
        'saveForStation rejects invalid hex'
    );
    $assertThrows(
        static fn () => $store->saveForStation('demo_radio', ['theme' => 'neon']),
        \InvalidArgumentException::class,
        'saveForStation rejects invalid theme'
    );
    $assertThrows(
        static fn () => $store->saveForStation('demo_radio', ['logo_url' => 'javascript:alert(1)']),
        \InvalidArgumentException::class,
        'saveForStation rejects javascript logo_url'
    );
    $assertThrows(
        static fn () => $store->saveForStation('demo_radio', ['socials' => ['instagram' => 'javascript:void(0)']]),
        \InvalidArgumentException::class,
        'saveForStation rejects javascript social URL'
    );

    // -----------------------------------------------------------------------
    // 3. Logo upload MIME, extension, size, replace, and delete tests
    // -----------------------------------------------------------------------
    $pngUpload = new FakeUploadedFile($validPng, 'brand.png', 'image/png');
    $pngSaved = $store->saveUploadedLogo('demo_radio', $pngUpload);
    $assertSame('demo_radio.png', $pngSaved['filename'], 'PNG logo saved with sanitized shortcode');
    $assertSame('/play-uploads/logos/demo_radio.png', $pngSaved['url'], 'PNG logo url correct');
    $assert(is_file($store->getLogosDir() . '/demo_radio.png'), 'PNG logo file exists on disk');

    $jpgSaved = $store->saveLogoBytes('demo_jpg', $validJpg, 'cover.jpg');
    $assertSame('demo_jpg.jpg', $jpgSaved['filename'], 'JPEG logo accepted');
    $assert(is_file($store->getLogosDir() . '/demo_jpg.jpg'), 'JPEG logo exists on disk');

    // Replace PNG with clean SVG — old PNG variant MUST be deleted.
    $svgSaved = $store->saveLogoBytes('demo_radio', $validSvg, 'brand.svg');
    $assertSame('demo_radio.svg', $svgSaved['filename'], 'SVG logo accepted');
    $assertSame('image/svg+xml', $svgSaved['mime'], 'SVG MIME normalized');
    $assert(!is_file($store->getLogosDir() . '/demo_radio.png'), 'old PNG variant deleted on SVG replace');
    $assert(is_file($store->getLogosDir() . '/demo_radio.svg'), 'new SVG variant exists on disk');

    // Security rejections
    $assertThrows(
        static fn () => $store->saveLogoBytes('demo_radio', '<?php system($_GET["c"]); ?>', 'evil.png'),
        \InvalidArgumentException::class,
        'reject PHP disguised as PNG'
    );
    $assertThrows(
        static fn () => $store->saveLogoBytes('demo_radio', $validPng, 'mismatch.svg'),
        \InvalidArgumentException::class,
        'reject PNG bytes with .svg extension'
    );
    $assertThrows(
        static fn () => $store->saveLogoBytes('demo_radio', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'xss.svg'),
        \InvalidArgumentException::class,
        'reject SVG with <script>'
    );
    $assertThrows(
        static fn () => $store->saveLogoBytes('demo_radio', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>', 'onload.svg'),
        \InvalidArgumentException::class,
        'reject SVG with onload handler'
    );
    $assertThrows(
        static fn () => $store->saveLogoBytes('demo_radio', '<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg>&xxe;</svg>', 'xxe.svg'),
        \InvalidArgumentException::class,
        'reject SVG with DOCTYPE/ENTITY'
    );
    $assertThrows(
        static fn () => $store->saveLogoBytes('demo_radio', str_repeat('A', BrandingStore::MAX_LOGO_BYTES + 1), 'huge.png'),
        \InvalidArgumentException::class,
        'reject logo exceeding 2 MiB'
    );

    // -----------------------------------------------------------------------
    // 4. AssetAction: allowlist, path traversal, nosniff, cache, SVG CSP
    // -----------------------------------------------------------------------
    $assetAction = new AssetAction($store, $assetsDir);

    $cssResp = $assetAction->serveAsset(new FakeRequest(), new FakeResponse(), ['file' => 'player.css']);
    $assertSame(200, $cssResp->getStatusCode(), 'player.css served 200');
    $assertSame('text/css; charset=utf-8', $cssResp->getHeaderLine('Content-Type'), 'player.css Content-Type');
    $assertSame('nosniff', $cssResp->getHeaderLine('X-Content-Type-Options'), 'player.css nosniff');
    $assert($cssResp->getHeaderLine('Cache-Control') !== '', 'player.css Cache-Control set');

    $navResp = $assetAction->serveAsset(new FakeRequest(), new FakeResponse(), ['file' => 'panel-nav.js']);
    $assertSame(200, $navResp->getStatusCode(), 'panel-nav.js served 200');
    $assertSame('text/javascript; charset=utf-8', $navResp->getHeaderLine('Content-Type'), 'panel-nav.js Content-Type');
    $assertSame('nosniff', $navResp->getHeaderLine('X-Content-Type-Options'), 'panel-nav.js nosniff');
    $assertSame('public, max-age=3600', $navResp->getHeaderLine('Cache-Control'), 'panel-nav.js Cache-Control');

    foreach (['../src/BrandingStore.php', '../../etc/passwd', 'secret.php', 'player.php', 'unknown.css', '..\\player.css'] as $badAsset) {
        $badResp = $assetAction->serveAsset(new FakeRequest(), new FakeResponse(), ['file' => $badAsset]);
        $assertSame(404, $badResp->getStatusCode(), "blocked asset path: {$badAsset}");
    }

    $svgResp = $assetAction->serveLogo(new FakeRequest(), new FakeResponse(), ['file' => 'demo_radio.svg']);
    $assertSame(200, $svgResp->getStatusCode(), 'uploaded SVG served 200');
    $assertSame('image/svg+xml', $svgResp->getHeaderLine('Content-Type'), 'uploaded SVG Content-Type');
    $assertSame('nosniff', $svgResp->getHeaderLine('X-Content-Type-Options'), 'uploaded SVG nosniff');
    $assertSame("default-src 'none'; sandbox", $svgResp->getHeaderLine('Content-Security-Policy'), 'uploaded SVG sandbox CSP');

    $jpgResp = $assetAction->serveLogo(new FakeRequest(), new FakeResponse(), ['file' => 'demo_jpg.jpg']);
    $assertSame(200, $jpgResp->getStatusCode(), 'uploaded JPEG served 200');
    $assertSame('image/jpeg', $jpgResp->getHeaderLine('Content-Type'), 'uploaded JPEG Content-Type');
    $assertSame('', $jpgResp->getHeaderLine('Content-Security-Policy'), 'non-SVG logo does not add SVG sandbox CSP');

    foreach (['../stations.json', 'demo_radio.php', 'DEMO_RADIO.svg', 'sub/demo_radio.svg', "demo_radio.svg\0.png"] as $badLogo) {
        $badResp = $assetAction->serveLogo(new FakeRequest(), new FakeResponse(), ['file' => $badLogo]);
        $assertSame(404, $badResp->getStatusCode(), "blocked logo path: {$badLogo}");
    }

    // -----------------------------------------------------------------------
    // 5. PlayerPageAction: public, embed, ?embed=1, X-Frame-Options, XSS JSON
    // -----------------------------------------------------------------------
    $xssStation = \TestHarness\makeStation(
        7,
        'demo_radio',
        'Demo </script><script>alert(1)</script> Radio',
        'Tagline & "Quotes" <test>'
    );
    $playerAction = new PlayerPageAction($store, $tplDir);

    $pubReq = new FakeRequest(station: $xssStation, headers: ['X-Forwarded-Proto' => 'https']);
    $pubResp = $playerAction->player($pubReq, new FakeResponse());
    $assertSame(200, $pubResp->getStatusCode(), 'public player returns 200');
    $assertSame('', $pubResp->getHeaderLine('X-Frame-Options'), 'public player does not set X-Frame-Options: *');
    $assertSame('index, nofollow', $pubResp->getHeaderLine('X-Robots-Tag'), 'public player robots header');

    $pubBody = (string)$pubResp->getBody();
    $assert(str_starts_with($pubBody, 'PLAYER|0|demo_radio|'), 'public player renders player.php with embed=false');
    $pubJson = substr($pubBody, strlen('PLAYER|0|demo_radio|'));
    $assert(!str_contains($pubJson, '</script>'), 'bootstrap JSON escapes </script>');
    $assert(str_contains($pubJson, '\u003C/script\u003E'), 'bootstrap JSON uses JSON_HEX_TAG');
    $decoded = json_decode($pubJson, true);
    $assert(is_array($decoded), 'bootstrap JSON decodes cleanly');
    $assertSame('Demo </script><script>alert(1)</script> Radio', $decoded['station']['name'], 'bootstrap JSON round-trips name');
    $assertSame(2, count($decoded['station']['mounts']), 'hidden mount excluded from mounts list');
    $assertSame(true, $decoded['station']['mounts'][0]['is_default'], 'default mount sorted first');
    $assertSame('mp3', $decoded['station']['mounts'][0]['format'], 'BackedEnum mount format serialized');

    $assertSame(true, $decoded['station']['pwa_enabled'], 'bootstrap JSON exposes pwa_enabled');
    $assertSame('/play/demo_radio/manifest.webmanifest', $decoded['station']['pwa_manifest_url'], 'bootstrap JSON exposes pwa_manifest_url');
    $assertSame('/play/demo_radio/sw.js', $decoded['station']['pwa_sw_url'], 'bootstrap JSON exposes pwa_sw_url');
    $assertSame('/play/demo_radio/icon-192.png', $decoded['station']['pwa_icon_192_url'], 'bootstrap JSON exposes pwa_icon_192_url');
    $assertSame('/play/demo_radio/icon-512.png', $decoded['station']['pwa_icon_512_url'], 'bootstrap JSON exposes pwa_icon_512_url');

    // Dedicated /embed route
    $embedResp = $playerAction->embed(new FakeRequest(station: $xssStation), new FakeResponse());
    $assertSame(200, $embedResp->getStatusCode(), 'embed route returns 200');
    $assertSame('*', $embedResp->getHeaderLine('X-Frame-Options'), 'embed route sets X-Frame-Options: *');
    $assertSame('noindex, nofollow', $embedResp->getHeaderLine('X-Robots-Tag'), 'embed route robots header');
    $assert(str_starts_with((string)$embedResp->getBody(), 'EMBED|1|demo_radio|'), 'embed route renders embed.php with embed=true');

    // Query param ?embed=1
    $qEmbedResp = $playerAction->player(new FakeRequest(station: $xssStation, query: ['embed' => '1']), new FakeResponse());
    $assertSame('*', $qEmbedResp->getHeaderLine('X-Frame-Options'), '?embed=1 sets X-Frame-Options: *');
    $assert(str_starts_with((string)$qEmbedResp->getBody(), 'EMBED|1|demo_radio|'), '?embed=1 renders embed.php');

    // Query param ?preview=1 (same-origin admin preview iframe)
    $previewResp = $playerAction->player(new FakeRequest(station: $xssStation, query: ['preview' => '1']), new FakeResponse());
    $assertSame(200, $previewResp->getStatusCode(), '?preview=1 returns 200');
    $assertSame('*', $previewResp->getHeaderLine('X-Frame-Options'), '?preview=1 sets X-Frame-Options: *');
    $assertSame("frame-ancestors 'self'", $previewResp->getHeaderLine('Content-Security-Policy'), '?preview=1 restricts framing to self');
    $assertSame('noindex, nofollow', $previewResp->getHeaderLine('X-Robots-Tag'), '?preview=1 sets noindex, nofollow');
    $assert(str_starts_with((string)$previewResp->getBody(), 'PLAYER|0|demo_radio|'), '?preview=1 renders player.php');
    $assertSame('', $pubResp->getHeaderLine('Content-Security-Policy'), 'plain /play/{station} does not set preview CSP');

    // -----------------------------------------------------------------------
    // 6. AdminCustomizerAction: render, CSRF rejection, save, upload, delete, reset
    // -----------------------------------------------------------------------
    $stationA = \TestHarness\makeStation(1, 'demo_radio', 'Demo Radio', 'Desc A');
    $stationB = \TestHarness\makeStation(2, 'night_fm', 'Night FM', 'Desc B');
    $repo = \TestHarness\makeStationRepo([$stationA, $stationB]);
    $adminAction = new AdminCustomizerAction($repo, $store, $tplDir);

    $csrf = new FakeCsrf('Token12345');
    $session = new FakeSession();

    // GET /play-admin
    $idxResp = $adminAction->index(new FakeRequest(csrf: $csrf, session: $session), new FakeResponse());
    $assertSame(200, $idxResp->getStatusCode(), 'admin index returns 200');
    $idxData = json_decode((string)$idxResp->getBody(), true);
    $assertSame(2, count($idxData['stations']), 'admin index lists all stations');
    $assertSame('demo_radio', $idxData['selected']['short_name'], 'admin index selects first station');
    $assertSame('Token12345', $idxData['csrf'], 'admin index passes CSRF token');
    $assertSame('/play-admin/', $idxData['urls']['switch_base'], 'admin urls switch_base matches contract');
    $assertSame('/play-admin/demo_radio/pwa-icon', $idxData['urls']['upload_pwa_icon'], 'admin urls includes upload_pwa_icon');
    $assertSame('/play-admin/demo_radio/pwa-icon/delete', $idxData['urls']['delete_pwa_icon'], 'admin urls includes delete_pwa_icon');
    $assertSame('/play/demo_radio/manifest.webmanifest', $idxData['urls']['manifest'], 'admin urls includes manifest');
    $assertSame('/play/demo_radio/icon-192.png', $idxData['urls']['pwa_icon_192'], 'admin urls includes pwa_icon_192');
    $assertSame('/play/demo_radio/icon-512.png', $idxData['urls']['pwa_icon_512'], 'admin urls includes pwa_icon_512');
    $assert(str_contains($idxData['embedSnippet'], '<iframe '), 'admin embedSnippet contains iframe');

    // CSRF rejection on all POST endpoints
    foreach (['save', 'uploadLogo', 'deleteLogo', 'uploadPwaIcon', 'deletePwaIcon', 'reset'] as $method) {
        $badCsrfReq = new FakeRequest(parsedBody: ['csrf' => 'WRONGTOKEN'], csrf: $csrf, session: $session);
        $badCsrfResp = $adminAction->{$method}($badCsrfReq, new FakeResponse(), ['station_id' => 'demo_radio']);
        $assertSame(403, $badCsrfResp->getStatusCode(), "admin {$method} rejects invalid CSRF with 403");

        $missingCsrfReq = new FakeRequest(parsedBody: [], csrf: $csrf, session: $session);
        $missingCsrfResp = $adminAction->{$method}($missingCsrfReq, new FakeResponse(), ['station_id' => 'demo_radio']);
        $assertSame(403, $missingCsrfResp->getStatusCode(), "admin {$method} rejects missing CSRF with 403");
    }

    // Valid CSRF save
    $saveReq = new FakeRequest(
        parsedBody: [
            'csrf' => 'Token12345',
            'tagline' => 'New Tagline',
            'accent_color' => '#0ea5e9',
            'theme' => 'dark',
            'show_visualizer' => '1',
            'show_listeners' => 'on',
            // show_history & show_sleep_timer intentionally omitted (unchecked)
            'custom_footer' => 'Footer Note',
            'socials' => [
                'whatsapp' => 'https://wa.me/628111111111',
                'youtube' => 'https://youtube.com/@demoradio',
            ],
        ],
        csrf: $csrf,
        session: $session
    );
    $saveResp = $adminAction->save($saveReq, new FakeResponse(), ['station_id' => 'demo_radio']);
    $assertSame(302, $saveResp->getStatusCode(), 'admin save redirects on success');
    $assertSame('/play-admin/demo_radio', $saveResp->getHeaderLine('Location'), 'admin save redirects back to station');

    $saved = $store->getForStation('demo_radio', 'Demo Radio', 'Desc A');
    $assertSame('New Tagline', $saved['tagline'], 'saved tagline persisted');
    $assertSame('#0ea5e9', $saved['accent_color'], 'saved accent_color persisted');
    $assertSame(true, $saved['show_visualizer'], 'checked visualizer persisted true');
    $assertSame(true, $saved['show_listeners'], 'checked listeners persisted true');
    $assertSame(false, $saved['show_history'], 'unchecked history persisted false');
    $assertSame(false, $saved['show_sleep_timer'], 'unchecked sleep timer persisted false');

    // Flash message popped once on next GET
    $afterSave = json_decode((string)$adminAction->edit(new FakeRequest(csrf: $csrf, session: $session), new FakeResponse(), ['station_id' => 'demo_radio'])->getBody(), true);
    $assertSame('success', $afterSave['flash']['type'], 'flash type is success after save');
    $secondGet = json_decode((string)$adminAction->edit(new FakeRequest(csrf: $csrf, session: $session), new FakeResponse(), ['station_id' => 'demo_radio'])->getBody(), true);
    $assertSame(null, $secondGet['flash'], 'flash cleared after being popped');

    // Delete logo via admin endpoint
    $delLogoResp = $adminAction->deleteLogo(new FakeRequest(parsedBody: ['csrf' => 'Token12345'], csrf: $csrf, session: $session), new FakeResponse(), ['station_id' => 'demo_radio']);
    $assertSame(302, $delLogoResp->getStatusCode(), 'admin deleteLogo redirects');
    $assert(!is_file($store->getLogosDir() . '/demo_radio.svg'), 'SVG deleted from disk by admin deleteLogo');
    $afterDel = $store->getForStation('demo_radio', 'Demo Radio', 'Desc A');
    $assertSame('', $afterDel['logo_file'], 'logo_file cleared after deleteLogo');
    $assertSame('', $afterDel['logo_url'], 'local logo_url cleared after deleteLogo');

    // Upload logo via admin endpoint
    $upReq = new FakeRequest(
        parsedBody: ['csrf' => 'Token12345'],
        files: ['logo' => new FakeUploadedFile($validPng, 'newlogo.png', 'image/png')],
        csrf: $csrf,
        session: $session
    );
    $upResp = $adminAction->uploadLogo($upReq, new FakeResponse(), ['station_id' => 'demo_radio']);
    $assertSame(302, $upResp->getStatusCode(), 'admin uploadLogo redirects');
    $assert(is_file($store->getLogosDir() . '/demo_radio.png'), 'uploaded logo saved by admin uploadLogo');

    // Reset station via admin endpoint
    $resetResp = $adminAction->reset(new FakeRequest(parsedBody: ['csrf' => 'Token12345'], csrf: $csrf, session: $session), new FakeResponse(), ['station_id' => 'demo_radio']);
    $assertSame(302, $resetResp->getStatusCode(), 'admin reset redirects');
    $assert(!$store->hasCustom('demo_radio'), 'station removed from stations.json after reset');
    $assert(!is_file($store->getLogosDir() . '/demo_radio.png'), 'logo file removed on reset');

    // Unknown station returns 404
    $assertSame(404, $adminAction->edit(new FakeRequest(csrf: $csrf, session: $session), new FakeResponse(), ['station_id' => 'missing'])->getStatusCode(), 'unknown station returns 404');

    // -----------------------------------------------------------------------
    // 7. RouteRegistrar route patterns & LIFO middleware order
    // -----------------------------------------------------------------------
    $app = new FakeApp();
    $registrar = new RouteRegistrar();
    $registrar(new BuildRoutes($app));

    $topPatterns = array_map(static fn ($r): string => $r->pattern, $app->routes);
    $assert(in_array('/play-assets/{file}', $topPatterns, true), 'registers /play-assets/{file}');
    $assert(in_array('/play-uploads/logos/{file}', $topPatterns, true), 'registers /play-uploads/logos/{file}');

    $publicGroup = $app->groups[0];
    $adminGroup = $app->groups[1];
    $assertSame('/play/{station_id}', $publicGroup->prefix, 'public group prefix');
    $assertSame(
        [StationPublicPage::class, GetStation::class, PublicAuth::class],
        $publicGroup->middleware,
        'public group LIFO middleware order'
    );

    $assertSame('/play-admin', $adminGroup->prefix, 'admin group prefix');
    $assertSame(4, count($adminGroup->middleware), 'admin group has 4 middlewares');
    $assert($adminGroup->middleware[0] instanceof Permissions, 'innermost admin middleware is Permissions');
    $assertSame(GlobalPermissions::Settings, $adminGroup->middleware[0]->action, 'Permissions requires GlobalPermissions::Settings');
    $assertSame(RequireLogin::class, $adminGroup->middleware[1], 'admin middleware[1] is RequireLogin');
    $assertSame(StandardAuth::class, $adminGroup->middleware[2], 'admin middleware[2] is StandardAuth');
    $assertSame(InjectSession::class, $adminGroup->middleware[3], 'outermost admin middleware is InjectSession');

    $adminRouteSignatures = array_map(static fn ($r): string => $r->method . ' ' . $r->pattern, $adminGroup->routes);
    $assertSame([
        'GET /play-admin',
        'GET /play-admin/{station_id}',
        'POST /play-admin/{station_id}/save',
        'POST /play-admin/{station_id}/logo',
        'POST /play-admin/{station_id}/logo/delete',
        'POST /play-admin/{station_id}/pwa-icon',
        'POST /play-admin/{station_id}/pwa-icon/delete',
        'POST /play-admin/{station_id}/reset',
    ], $adminRouteSignatures, 'admin group registers all 8 expected routes');

    $publicRouteSignatures = array_map(static fn ($r): string => $r->method . ' ' . $r->pattern, $publicGroup->routes);
    $assertSame([
        'GET /play/{station_id}',
        'GET /play/{station_id}/manifest.webmanifest',
        'GET /play/{station_id}/sw.js',
        'GET /play/{station_id}/icon-{size:192|512}.png',
        'GET /play/{station_id}/embed',
    ], $publicRouteSignatures, 'public group registers player, PWA, and embed routes');

    // -----------------------------------------------------------------------
    // 8. ViewHookListener: bodyjs injection & double-injection guard
    // -----------------------------------------------------------------------
    $view = new View();
    $viewHook = new ViewHookListener();
    $viewHook(new BuildView($view));
    $bodyJsOnce = (string)$view->getSections()->get('bodyjs', '');
    $assert(
        str_contains($bodyJsOnce, '<script defer src="/play-assets/panel-nav.js"></script>'),
        'ViewHookListener appends panel-nav.js script tag to bodyjs'
    );
    $viewHook(new BuildView($view));
    $bodyJsTwice = (string)$view->getSections()->get('bodyjs', '');
    $assertSame(
        1,
        substr_count($bodyJsTwice, '/play-assets/panel-nav.js'),
        'ViewHookListener does not double-inject panel-nav.js'
    );
    $assertSame($bodyJsOnce, $bodyJsTwice, 'ViewHookListener is idempotent on repeat invocation');

    // -----------------------------------------------------------------------
    // 9. PwaAction & BrandingStore PWA icons (GD resize, manifest, SW, reset)
    // -----------------------------------------------------------------------
    $pwaAction = new PwaAction($store);
    $pwaStation = \TestHarness\makeStation(9, 'deep_wave', 'Deep O Wave', 'Late night groove');

    // Manifest with defaults
    $manifestResp = $pwaAction->manifest(new FakeRequest(station: $pwaStation), new FakeResponse());
    $assertSame(200, $manifestResp->getStatusCode(), 'manifest returns 200');
    $assertSame('application/manifest+json; charset=utf-8', $manifestResp->getHeaderLine('Content-Type'), 'manifest Content-Type');
    $assertSame('no-cache', $manifestResp->getHeaderLine('Cache-Control'), 'manifest Cache-Control');
    $manifest = json_decode((string)$manifestResp->getBody(), true);
    $assert(is_array($manifest), 'manifest is valid JSON');
    $assertSame('/play/deep_wave', $manifest['id'], 'manifest id');
    $assertSame('/play/deep_wave', $manifest['start_url'], 'manifest start_url');
    $assertSame('/play/deep_wave', $manifest['scope'], 'manifest scope');
    $assertSame('standalone', $manifest['display'], 'manifest display');
    $assertSame('Deep O Wave', $manifest['name'], 'manifest name falls back to station_name');
    $assertSame('Deep O Wave', $manifest['short_name'], 'manifest short_name falls back to first 12 chars');
    $assertSame('#0b0c10', $manifest['theme_color'], 'manifest default theme_color');
    $assertSame('#0b0c10', $manifest['background_color'], 'manifest default background_color');
    $assertSame(3, count($manifest['icons']), 'manifest has 3 icons (192, 512 any, 512 maskable)');
    $assertSame('maskable', $manifest['icons'][2]['purpose'], 'manifest 3rd icon is maskable');

    // Service worker headers & network-only guards
    $swResp = $pwaAction->serviceWorker(new FakeRequest(station: $pwaStation), new FakeResponse());
    $assertSame(200, $swResp->getStatusCode(), 'sw.js returns 200');
    $assertSame('text/javascript; charset=utf-8', $swResp->getHeaderLine('Content-Type'), 'sw.js Content-Type');
    $assertSame('/play/deep_wave', $swResp->getHeaderLine('Service-Worker-Allowed'), 'sw.js Service-Worker-Allowed');
    $assertSame('no-cache', $swResp->getHeaderLine('Cache-Control'), 'sw.js Cache-Control');
    $swBody = (string)$swResp->getBody();
    $assert(str_contains($swBody, 'mpp-deep_wave-v2.3.0'), 'sw.js uses per-station versioned cache name');
    $assert(str_contains($swBody, "'/listen/'") && str_contains($swBody, "'/api/'"), 'sw.js keeps /listen/ and /api/ network-only');
    $assert(str_contains($swBody, "'/play-admin'") && str_contains($swBody, "'/admin'"), 'sw.js keeps admin routes network-only');

    // Default generated PNG icons (valid magic bytes + exact dimensions)
    foreach ([192, 512] as $px) {
        $iconResp = $pwaAction->icon(new FakeRequest(station: $pwaStation), new FakeResponse(), ['size' => (string)$px]);
        $assertSame(200, $iconResp->getStatusCode(), "default icon-{$px}.png returns 200");
        $assertSame('image/png', $iconResp->getHeaderLine('Content-Type'), "default icon-{$px}.png Content-Type");
        $assertSame('nosniff', $iconResp->getHeaderLine('X-Content-Type-Options'), "default icon-{$px}.png nosniff");
        $iconBytes = (string)$iconResp->getBody();
        $assert(str_starts_with($iconBytes, "\x89PNG\r\n\x1a\n"), "default icon-{$px}.png has valid PNG signature");
        $dim = @getimagesizefromstring($iconBytes);
        $assertSame([$px, $px], is_array($dim) ? [$dim[0], $dim[1]] : null, "default icon-{$px}.png dimensions match");
    }

    // Custom raster upload (rectangular 300x180 PNG -> square centre-cropped 192 & 512 PNGs)
    $srcImg = imagecreatetruecolor(300, 180);
    imagefilledrectangle($srcImg, 0, 0, 300, 180, (int)imagecolorallocate($srcImg, 232, 168, 73));
    ob_start();
    imagepng($srcImg);
    $rectPng = (string)ob_get_clean();

    $pwaUpReq = new FakeRequest(
        parsedBody: ['csrf' => 'Token12345'],
        files: ['pwa_icon' => new FakeUploadedFile($rectPng, 'app-icon.png', 'image/png')],
        csrf: $csrf,
        session: $session
    );
    $repo->stations[] = $pwaStation;
    $pwaUpResp = $adminAction->uploadPwaIcon($pwaUpReq, new FakeResponse(), ['station_id' => 'deep_wave']);
    $assertSame(302, $pwaUpResp->getStatusCode(), 'admin uploadPwaIcon redirects');
    $path192 = $store->getPwaIconPath('deep_wave', 192);
    $path512 = $store->getPwaIconPath('deep_wave', 512);
    $assert($path192 !== null && is_file($path192), 'resized 192x192 PNG saved on disk');
    $assert($path512 !== null && is_file($path512), 'resized 512x512 PNG saved on disk');
    $dim192 = @getimagesize((string)$path192);
    $dim512 = @getimagesize((string)$path512);
    $assertSame([192, 192], is_array($dim192) ? [$dim192[0], $dim192[1]] : null, 'uploaded PWA icon resized to 192x192');
    $assertSame([512, 512], is_array($dim512) ? [$dim512[0], $dim512[1]] : null, 'uploaded PWA icon resized to 512x512');

    // Manifest appends ?v=<mtime> when custom icon exists
    $manifestV = json_decode((string)$pwaAction->manifest(new FakeRequest(station: $pwaStation), new FakeResponse())->getBody(), true);
    $assert(str_contains((string)$manifestV['icons'][0]['src'], '?v='), 'manifest cache-busts uploaded custom icon');

    // Serves uploaded icon bytes
    $customIconResp = $pwaAction->icon(new FakeRequest(station: $pwaStation), new FakeResponse(), ['size' => '192']);
    $assertSame(file_get_contents((string)$path192), (string)$customIconResp->getBody(), 'icon route serves uploaded 192 PNG');

    // Reject undersized / malicious PWA icons
    $assertThrows(
        static fn () => $store->savePwaIconBytes('deep_wave', $validPng, 'tiny.png'),
        \InvalidArgumentException::class,
        'rejects PWA icon smaller than 64x64'
    );
    $assertThrows(
        static fn () => $store->savePwaIconBytes('deep_wave', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'xss.svg'),
        \InvalidArgumentException::class,
        'rejects malicious SVG PWA icon'
    );

    // Save custom PWA metadata + disable PWA -> manifest & sw return 404
    $store->saveForStation('deep_wave', [
        'pwa_enabled' => false,
        'pwa_name' => 'Deep Wave Radio',
        'pwa_short_name' => 'DeepWave',
        'pwa_theme_color' => '#111827',
        'pwa_bg_color' => '#09090b',
    ]);
    $savedPwa = $store->getForStation('deep_wave', 'Deep O Wave', 'Late night groove');
    $assertSame(false, $savedPwa['pwa_enabled'], 'pwa_enabled saved false');
    $assertSame('Deep Wave Radio', $savedPwa['pwa_name'], 'pwa_name saved');
    $assertSame('DeepWave', $savedPwa['pwa_short_name'], 'pwa_short_name saved');
    $assertSame('#111827', $savedPwa['pwa_theme_color'], 'pwa_theme_color saved');
    $assertSame('#09090b', $savedPwa['pwa_bg_color'], 'pwa_bg_color saved');
    $assertSame(404, $pwaAction->manifest(new FakeRequest(station: $pwaStation), new FakeResponse())->getStatusCode(), 'manifest returns 404 when pwa_enabled is false');
    $assertSame(404, $pwaAction->serviceWorker(new FakeRequest(station: $pwaStation), new FakeResponse())->getStatusCode(), 'sw.js returns 404 when pwa_enabled is false');

    // Admin deletePwaIcon removes files and clears metadata
    $delPwaResp = $adminAction->deletePwaIcon(new FakeRequest(parsedBody: ['csrf' => 'Token12345'], csrf: $csrf, session: $session), new FakeResponse(), ['station_id' => 'deep_wave']);
    $assertSame(302, $delPwaResp->getStatusCode(), 'admin deletePwaIcon redirects');
    $assertSame(null, $store->getPwaIconPath('deep_wave', 192), '192 icon deleted by deletePwaIcon');
    $assertSame(null, $store->getPwaIconPath('deep_wave', 512), '512 icon deleted by deletePwaIcon');
    $afterDelPwa = $store->getForStation('deep_wave', 'Deep O Wave', 'Late night groove');
    $assertSame('', $afterDelPwa['pwa_icon_file'], 'pwa_icon_file cleared after deletePwaIcon');

    // resetStation also deletes uploaded PWA icons
    $store->savePwaIconBytes('deep_wave', $rectPng, 'reupload.png');
    $assert($store->getPwaIconPath('deep_wave', 512) !== null, 're-uploaded 512 icon exists before reset');
    $store->resetStation('deep_wave');
    $assertSame(null, $store->getPwaIconPath('deep_wave', 512), 'resetStation removes PWA icon files');

    echo "Results: {$passed} passed, {$failed} failed.\n";
    exit($failed === 0 ? 0 : 1);
}
