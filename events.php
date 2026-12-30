<?php

declare(strict_types=1);

use App\CallableEventDispatcherInterface;
use App\Event\BuildRoutes;
use App\Event\BuildView;
use Plugin\ModernPublicPlayer\RouteRegistrar;
use Plugin\ModernPublicPlayer\ViewHookListener;

return static function (CallableEventDispatcherInterface $dispatcher): void {
    $dispatcher->addCallableListener(
        BuildRoutes::class,
        RouteRegistrar::class
    );

    $dispatcher->addCallableListener(
        BuildView::class,
        ViewHookListener::class
    );
};
