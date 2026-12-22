<?php

declare(strict_types=1);

use Stijnhau\LocaleBundle\Controller\LocaleController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/*
 * /locale/{locale}: switches the language and goes back.
 *
 * stijnhau_locale:
 *     resource: '@StijnhauLocaleBundle/config/routes.php'
 *
 * Guests use it too, so it must be reachable without being signed in.
 */
return static function (RoutingConfigurator $routes): void {
    $routes->add(LocaleController::ROUTE, '/locale/{locale}')
        ->controller([LocaleController::class, 'switch'])
        ->methods(['GET']);
};
