<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle;

use Stijnhau\LocaleBundle\Model\LocaleUserInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Translates text for someone other than (or besides) whoever made the
 * current request (a push notification, a live alert, an email) in the
 * language they picked. Someone who never picked one, or one that's no longer
 * on offer, gets the current language: the request's, or the default in a
 * worker. Locales::forUser() always falls back to the default instead.
 */
final readonly class RecipientTranslator
{
    public function __construct(
        private TranslatorInterface $translator,
        private LocaleSwitcher $localeSwitcher,
        private Locales $locales,
    ) {
    }

    /** A plain string is a message id of the default domain. */
    public function trans(LocaleUserInterface $recipient, string|TranslatableMessage $text): string
    {
        $text = \is_string($text) ? StoredMessage::decode($text) : $text;

        return $this->run($recipient, fn (): string => $text->trans($this->translator));
    }

    /**
     * Runs $callback with the recipient's language switched on everywhere
     * (translator, router, Twig) and the previous one restored afterwards.
     *
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    public function run(LocaleUserInterface $recipient, callable $callback): mixed
    {
        $locale = $recipient->getLocale();

        return null !== $locale && $this->locales->isEnabled($locale)
            ? $this->localeSwitcher->runWithLocale($locale, $callback)
            : $callback();
    }
}
