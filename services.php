<?php

declare(strict_types=1);

use App\Entity\Repository\StationRepository;
use Plugin\ModernPublicPlayer\AdminCustomizerAction;
use Plugin\ModernPublicPlayer\AssetAction;
use Plugin\ModernPublicPlayer\BrandingStore;
use Plugin\ModernPublicPlayer\PlayerPageAction;
use Plugin\ModernPublicPlayer\PwaAction;
use Plugin\ModernPublicPlayer\RouteRegistrar;
use Plugin\ModernPublicPlayer\ViewHookListener;
use Psr\Container\ContainerInterface;

// Support COMPOSER_PLUGIN_MODE=false (default in AzuraCast 0.24.x) without rebuilding vendor/autoload.php.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Plugin\\ModernPublicPlayer\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

return [
    BrandingStore::class => static fn (): BrandingStore => new BrandingStore(),

    AssetAction::class => static fn (ContainerInterface $di): AssetAction => new AssetAction(
        $di->get(BrandingStore::class),
        __DIR__ . '/assets'
    ),

    PlayerPageAction::class => static fn (ContainerInterface $di): PlayerPageAction => new PlayerPageAction(
        $di->get(BrandingStore::class),
        __DIR__ . '/templates'
    ),

    PwaAction::class => static fn (ContainerInterface $di): PwaAction => new PwaAction(
        $di->get(BrandingStore::class)
    ),

    AdminCustomizerAction::class => static fn (ContainerInterface $di): AdminCustomizerAction => new AdminCustomizerAction(
        $di->get(StationRepository::class),
        $di->get(BrandingStore::class),
        __DIR__ . '/templates'
    ),

    RouteRegistrar::class => static fn (): RouteRegistrar => new RouteRegistrar(),

    ViewHookListener::class => static fn (): ViewHookListener => new ViewHookListener(),
];
