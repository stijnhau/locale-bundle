<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Tests\App;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Stijnhau\LocaleBundle\Locales;
use Stijnhau\LocaleBundle\RecipientTranslator;
use Stijnhau\LocaleBundle\StijnhauLocaleBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SecurityBundle();
        yield new TwigBundle();
        yield new DoctrineBundle();
        yield new StijnhauLocaleBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/stijnhau_locale_bundle_tests/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/stijnhau_locale_bundle_tests/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'router' => ['utf8' => true],
            'default_locale' => 'en',
            // The default isn't the first one on purpose.
            'enabled_locales' => ['fr', 'en', 'nl'],
            'translator' => ['default_path' => __DIR__.'/translations'],
            'error_controller' => PageController::class.'::error',
        ]);
        $container->extension('doctrine', [
            'dbal' => ['driver' => 'pdo_sqlite', 'path' => sys_get_temp_dir().'/stijnhau_locale_bundle_tests/'.getmypid().'.db'],
            'orm' => ['mappings' => ['Test' => ['type' => 'attribute', 'is_bundle' => false, 'dir' => __DIR__, 'prefix' => __NAMESPACE__]]],
        ]);
        $container->extension('security', [
            'password_hashers' => [User::class => 'plaintext'],
            'providers' => ['users' => ['entity' => ['class' => User::class, 'property' => 'email']]],
            'firewalls' => ['main' => [
                'lazy' => true,
                'provider' => 'users',
                'form_login' => ['login_path' => 'page', 'check_path' => 'login', 'default_target_path' => 'page'],
            ]],
            'access_control' => [['path' => '^/admin', 'roles' => 'ROLE_ADMIN']],
        ]);

        $services = $container->services();
        $services->set(PageController::class)->args([service('translator'), service('twig')])->tag('controller.service_arguments')->public();
        $services->alias('test.locales', Locales::class)->public();
        $services->alias('test.recipient_translator', RecipientTranslator::class)->public();
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(\dirname(__DIR__, 2).'/config/routes.php');
        foreach (['page' => '/page', 'admin' => '/admin', 'own_locale' => '/share/{_locale}'] as $name => $path) {
            $routes->add($name, $path)->controller([PageController::class, 'page']);
        }
        $routes->add('stateless', '/stateless')->controller([PageController::class, 'page'])->stateless();
        $routes->add('switcher', '/switcher')->controller([PageController::class, 'switcher']);
        $routes->add('login', '/login');
    }
}
