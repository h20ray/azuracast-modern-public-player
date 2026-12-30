<?php

declare(strict_types=1);

namespace Plugin\ModernPublicPlayer;

use App\Enums\GlobalPermissions;
use App\Event\BuildRoutes;
use App\Middleware\Auth\PublicAuth;
use App\Middleware\Auth\StandardAuth;
use App\Middleware\GetStation;
use App\Middleware\InjectSession;
use App\Middleware\Permissions;
use App\Middleware\RequireLogin;
use App\Middleware\StationPublicPage;
use Slim\Interfaces\RouteCollectorProxyInterface;

final class RouteRegistrar
{
    public function __invoke(BuildRoutes $event): void
    {
        $app = $event->getApp();

        // Static assets & uploaded logos (no session or station middleware required).
        $app->get('/play-assets/{file}', [AssetAction::class, 'serveAsset'])
            ->setName('modern_player:asset');

        $app->get('/play-uploads/logos/{file}', [AssetAction::class, 'serveLogo'])
            ->setName('modern_player:logo');

        // Public modern player & embed widget.
        // Slim 4 middleware runs LIFO: PublicAuth -> GetStation -> StationPublicPage.
        $app->group('/play/{station_id}', function (RouteCollectorProxyInterface $group): void {
            $group->get('', [PlayerPageAction::class, 'player'])
                ->setName('modern_player:public');

            $group->get('/manifest.webmanifest', [PwaAction::class, 'manifest'])
                ->setName('modern_player:manifest');

            $group->get('/sw.js', [PwaAction::class, 'serviceWorker'])
                ->setName('modern_player:sw');

            $group->get('/icon-{size:192|512}.png', [PwaAction::class, 'icon'])
                ->setName('modern_player:icon');

            $group->get('/embed', [PlayerPageAction::class, 'embed'])
                ->setName('modern_player:embed');
        })
            ->add(StationPublicPage::class)
            ->add(GetStation::class)
            ->add(PublicAuth::class);

        // Authenticated Admin Customizer UI.
        // Slim 4 middleware runs LIFO: InjectSession -> StandardAuth -> RequireLogin -> Permissions.
        $app->group('/play-admin', function (RouteCollectorProxyInterface $group): void {
            $group->get('', [AdminCustomizerAction::class, 'index'])
                ->setName('modern_player:admin:index');

            $group->get('/{station_id}', [AdminCustomizerAction::class, 'edit'])
                ->setName('modern_player:admin:edit');

            $group->post('/{station_id}/save', [AdminCustomizerAction::class, 'save'])
                ->setName('modern_player:admin:save');

            $group->post('/{station_id}/logo', [AdminCustomizerAction::class, 'uploadLogo'])
                ->setName('modern_player:admin:logo');

            $group->post('/{station_id}/logo/delete', [AdminCustomizerAction::class, 'deleteLogo'])
                ->setName('modern_player:admin:logo_delete');

            $group->post('/{station_id}/pwa-icon', [AdminCustomizerAction::class, 'uploadPwaIcon'])
                ->setName('modern_player:admin:pwa_icon');

            $group->post('/{station_id}/pwa-icon/delete', [AdminCustomizerAction::class, 'deletePwaIcon'])
                ->setName('modern_player:admin:pwa_icon_delete');

            $group->post('/{station_id}/reset', [AdminCustomizerAction::class, 'reset'])
                ->setName('modern_player:admin:reset');
        })
            ->add(new Permissions(GlobalPermissions::Settings))
            ->add(RequireLogin::class)
            ->add(StandardAuth::class)
            ->add(InjectSession::class);
    }
}
