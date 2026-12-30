<?php

declare(strict_types=1);

use App\CallableEventDispatcherInterface;
use App\Event\BuildRoutes;
use Plugin\ModernPublicPlayer\RouteRegistrar;

return static function (CallableEventDispatcherInterface $dispatcher): void {
    $dispatcher->addCallableListener(
        BuildRoutes::class,
        RouteRegistrar::class
    );
};
