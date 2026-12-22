<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Twig;

use Stijnhau\LocaleBundle\Locales;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class LocaleExtension extends AbstractExtension
{
    public function __construct(
        private readonly Locales $locales,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            // code => name, for the language switcher.
            new TwigFunction('available_locales', $this->locales->all(...)),
        ];
    }
}
