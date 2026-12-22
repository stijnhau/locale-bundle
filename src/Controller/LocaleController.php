<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Stijnhau\LocaleBundle\Locales;
use Stijnhau\LocaleBundle\Model\LocaleUserInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Switches the language: in the session for everyone, and on the account of
 * who is signed in. Then back to the page they came from.
 */
final readonly class LocaleController
{
    public const string ROUTE = 'stijnhau_locale_switch';

    public function __construct(
        private Locales $locales,
        private Security $security,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function switch(string $locale, Request $request): RedirectResponse
    {
        if (!$this->locales->isEnabled($locale)) {
            throw new NotFoundHttpException(\sprintf('Unknown language "%s".', $locale));
        }

        $request->getSession()->set(Locales::SESSION_KEY, $locale);

        $user = $this->security->getUser();
        // Not for a login that still waits for its two-factor code.
        if ($user instanceof LocaleUserInterface && $this->security->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            $user->setLocale($locale);
            $this->entityManager->flush();
        }

        // Only to a page of this site, and not to this very link: that would go round forever.
        $referer = (string) $request->headers->get('referer');
        if (parse_url($referer, \PHP_URL_HOST) === $request->getHost() && $referer !== $request->getUri()) {
            return new RedirectResponse($referer);
        }

        return new RedirectResponse($request->getBaseUrl().'/');
    }
}
