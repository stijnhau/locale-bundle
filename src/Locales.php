<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle;

use Stijnhau\LocaleBundle\Model\LocaleUserInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * The languages the app is translated into (framework.enabled_locales), and
 * which one to use for whom.
 */
final readonly class Locales
{
    /** Where the language is kept in the session. */
    public const string SESSION_KEY = '_locale';

    /** @var non-empty-list<string> */
    private array $enabled;

    /**
     * @param list<string> $enabled
     */
    public function __construct(
        array $enabled,
        private string $default,
    ) {
        $this->enabled = array_values($enabled) ?: [$default];
    }

    /**
     * Each language by its own name for itself: someone looking for French
     * looks for "Français", whatever language the page is in.
     *
     * @return array<string, string> code => name, in the configured order
     */
    public function all(): array
    {
        $names = [];
        foreach ($this->enabled as $locale) {
            $names[$locale] = mb_ucfirst(\Locale::getDisplayName($locale, $locale) ?: $locale);
        }

        return $names;
    }

    public function isEnabled(mixed $locale): bool
    {
        return \is_string($locale) && \in_array($locale, $this->enabled, true);
    }

    /** The best match for the browser's Accept-Language header, else the default. */
    public function forBrowser(Request $request): string
    {
        // getPreferredLanguage() falls back to the first one it's given.
        return $request->getPreferredLanguage(array_values(array_unique([$this->default, ...$this->enabled]))) ?? $this->default;
    }

    /**
     * The language to write to someone in when they aren't the one looking
     * at the page (mails, push notifications): the one they picked, else
     * the default.
     */
    public function forUser(LocaleUserInterface $user): string
    {
        $locale = $user->getLocale();

        return null !== $locale && $this->isEnabled($locale) ? $locale : $this->default;
    }
}
