<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle;

use Stijnhau\LocaleBundle\Controller\LocaleController;
use Stijnhau\LocaleBundle\EventListener\LocaleListener;
use Stijnhau\LocaleBundle\Twig\LocaleExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * No configuration of its own: the languages are framework.enabled_locales,
 * and framework.default_locale is for browsers that speak none of them.
 */
final class StijnhauLocaleBundle extends AbstractBundle
{
    protected string $extensionAlias = 'stijnhau_locale';

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services()->defaults()->private();

        $services->set(Locales::class)
            ->args(['%kernel.enabled_locales%', '%kernel.default_locale%']);

        $services->set(RecipientTranslator::class)
            ->args([service('translator'), service('translation.locale_switcher'), service(Locales::class)]);

        $services->set(LocaleListener::class)
            ->args([service(Locales::class), service('security.helper'), service('translation.locale_switcher')])
            ->tag('kernel.event_subscriber');

        // Not autoconfigured: that would put it on an app's routing.controllers import.
        $services->set(LocaleController::class)
            ->args([service(Locales::class), service('security.helper'), service('doctrine.orm.entity_manager')])
            ->tag('controller.service_arguments')
            ->public();

        $services->set(LocaleExtension::class)
            ->args([service(Locales::class)])
            ->tag('twig.extension');
    }
}
