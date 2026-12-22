<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Tests\App;

use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/** Every page says which language the request and the translator are in. */
final readonly class PageController
{
    public function __construct(
        private LocaleAwareInterface $translator,
        private Environment $twig,
    ) {
    }

    public function page(Request $request): Response
    {
        return new Response($request->getLocale().'/'.$this->translator->getLocale());
    }

    public function switcher(): Response
    {
        return new Response($this->twig->createTemplate('{% for code, name in available_locales() %}{{ path("stijnhau_locale_switch", {locale: code}) }}={{ name }} {% endfor %}')->render());
    }

    public function error(FlattenException $exception, Request $request): Response
    {
        return new Response($request->getLocale().'/'.$this->translator->getLocale(), $exception->getStatusCode());
    }
}
