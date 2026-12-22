<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\EventListener;

use Stijnhau\LocaleBundle\Locales;
use Stijnhau\LocaleBundle\Model\LocaleUserInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * Picks the language of each page: the one saved on the user's account, else
 * the one picked this session (guests too), else the best match for the
 * browser's Accept-Language header, else framework.default_locale.
 *
 * Left alone: a route with {_locale} in its path, which says its language
 * itself, and a stateless one, which must not depend on who is asking.
 */
final readonly class LocaleListener implements EventSubscriberInterface
{
    public function __construct(
        private Locales $locales,
        private Security $security,
        private LocaleSwitcher $localeSwitcher,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [
                // After the router (32), before Symfony's LocaleListener (16) and
                // the firewall (8), whose login errors are translated too.
                ['fromSessionOrBrowser', 20],
                // The firewall knows who it is now.
                ['fromAccount', 7],
            ],
            // Before the error page is rendered (-128), from a copy of the request.
            KernelEvents::EXCEPTION => ['onException', 0],
            LoginSuccessEvent::class => 'onLogin',
        ];
    }

    public function fromSessionOrBrowser(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $this->hasOwnLocale($request)) {
            return;
        }

        // Not a new session: that would start one for every passer-by.
        $picked = $request->hasPreviousSession() ? $request->getSession()->get(Locales::SESSION_KEY) : null;
        $this->apply($request, $this->locales->isEnabled($picked) ? $picked : $this->locales->forBrowser($request));
    }

    public function fromAccount(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $this->hasOwnLocale($request)) {
            return;
        }

        $user = $this->security->getUser();
        if ($user instanceof LocaleUserInterface && $this->locales->isEnabled($user->getLocale())) {
            $this->apply($request, $user->getLocale());
        }
    }

    /** A 404 from the router or a 403 from the firewall comes before the language was picked. */
    public function onException(ExceptionEvent $event): void
    {
        $request = new RequestEvent($event->getKernel(), $event->getRequest(), $event->getRequestType());
        $this->fromSessionOrBrowser($request);
        $this->fromAccount($request);
    }

    /** In the session too, for what comes before the firewall has loaded the user: a 404. */
    public function onLogin(LoginSuccessEvent $event): void
    {
        $request = $event->getRequest();
        $user = $event->getUser();
        if ($user instanceof LocaleUserInterface && $this->locales->isEnabled($user->getLocale()) && !$request->attributes->getBoolean('_stateless') && $request->hasSession()) {
            $request->getSession()->set(Locales::SESSION_KEY, $user->getLocale());
        }
    }

    private function hasOwnLocale(Request $request): bool
    {
        return $request->attributes->has('_locale') || $request->attributes->getBoolean('_stateless');
    }

    /** The translator, router and the like got the request's language before this: they need telling. */
    private function apply(Request $request, string $locale): void
    {
        $request->setLocale($locale);
        $this->localeSwitcher->setLocale($locale);
    }
}
