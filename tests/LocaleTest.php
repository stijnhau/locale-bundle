<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Stijnhau\LocaleBundle\Locales;
use Stijnhau\LocaleBundle\RecipientTranslator;
use Stijnhau\LocaleBundle\Tests\App\User;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\TranslatableMessage;

final class LocaleTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $tool = new SchemaTool($this->em());
        $tool->dropDatabase();
        $tool->createSchema($this->em()->getMetadataFactory()->getAllMetadata());
    }

    public function testAGuestGetsTheirBrowsersLanguageAndNoSession(): void
    {
        $this->assertLanguage('nl', '/page', 'nl-BE,nl;q=0.9,en;q=0.8');
        $this->assertLanguage('fr', '/page', 'fr');
        // None the app speaks: the default, though French is listed first.
        $this->assertLanguage('en', '/page', 'de');
        self::assertSame([], $this->client->getCookieJar()->all());
    }

    public function testAGuestsPickBeatsTheBrowserForTheRestOfTheVisit(): void
    {
        $this->client->request('GET', '/locale/nl', server: ['HTTP_REFERER' => 'http://localhost/page?a=1']);
        self::assertResponseRedirects('http://localhost/page?a=1');

        $this->assertLanguage('nl', '/page', 'fr');
    }

    public function testSwitchingOnlyGoesBackToAPageOfThisSite(): void
    {
        foreach (['https://evil.example/', 'http://localhost.evil.example/', 'http://localhost/locale/nl', 'nonsense', ''] as $referer) {
            $this->client->request('GET', '/locale/nl', server: ['HTTP_REFERER' => $referer]);
            self::assertResponseRedirects('/');
        }
    }

    public function testAnUnknownLanguageIsA404AndChangesNothing(): void
    {
        $this->client->request('GET', '/locale/de');
        self::assertResponseStatusCodeSame(404);
        $this->assertLanguage('fr', '/page', 'fr');
    }

    public function testASignedInUsersPickIsSavedAndFollowsThemToAnotherBrowser(): void
    {
        $this->client->loginUser($this->user());
        $this->client->request('GET', '/locale/fr');
        $this->em()->clear();
        $user = $this->em()->getRepository(User::class)->findOneBy([]);
        self::assertSame('fr', $user->getLocale());

        $this->client->getCookieJar()->clear();
        $this->client->loginUser($user);
        $this->assertLanguage('fr', '/page', 'nl');
    }

    public function testWithoutASavedLanguageAUserKeepsWhatTheyPickedAsAGuest(): void
    {
        $this->user();
        $this->client->request('GET', '/locale/nl');
        $this->logIn();
        $this->assertLanguage('nl', '/page', 'fr');
    }

    public function testErrorPagesAreInTheirLanguageToo(): void
    {
        $this->assertLanguage('nl', '/nowhere', 'nl', 404);

        $this->user('fr');
        $this->logIn();
        $this->assertLanguage('fr', '/admin', 'nl', 403);
        // The router fails before the firewall knows who it is.
        $this->assertLanguage('fr', '/nowhere', 'nl', 404);
    }

    public function testAPageWithItsOwnLanguageAndAStatelessOneAreLeftAlone(): void
    {
        $this->client->loginUser($this->user('fr'));
        $this->assertLanguage('nl', '/share/nl', 'fr');
        $this->assertLanguage('en', '/stateless', 'fr');
    }

    public function testALanguageThatIsNoLongerOnOfferIsIgnored(): void
    {
        $this->client->loginUser($this->user('de'));
        $this->assertLanguage('nl', '/page', 'nl');
    }

    public function testTheSwitcherNamesEachLanguageInThatLanguage(): void
    {
        $this->client->request('GET', '/switcher', server: ['HTTP_ACCEPT_LANGUAGE' => 'nl']);
        self::assertSame('/locale/fr=Français /locale/en=English /locale/nl=Nederlands ', $this->client->getResponse()->getContent());
    }

    public function testTheLanguageToWriteToSomeoneIn(): void
    {
        $locales = static::getContainer()->get('test.locales');
        self::assertInstanceOf(Locales::class, $locales);
        self::assertSame('nl', $locales->forUser((new User())->setLocale('nl')));
        self::assertSame('en', $locales->forUser(new User()));
        self::assertSame('en', $locales->forUser((new User())->setLocale('de')));
        self::assertSame(['en' => 'English'], (new Locales([], 'en'))->all());
    }

    public function testWritingToSomeoneInTheirLanguage(): void
    {
        $container = static::getContainer();
        $recipients = $container->get('test.recipient_translator');
        self::assertInstanceOf(RecipientTranslator::class, $recipients);
        $container->get('translation.locale_switcher')->setLocale('fr');

        $dutch = (new User())->setLocale('nl');
        self::assertSame('Hallo', $recipients->trans($dutch, 'hello'));
        self::assertSame('Hallo per mail', $recipients->trans($dutch, new TranslatableMessage('hello', domain: 'mail')));
        // Never picked one, or one that's gone: the language of the moment.
        self::assertSame('Bonjour', $recipients->trans(new User(), 'hello'));
        self::assertSame('Bonjour', $recipients->trans((new User())->setLocale('de'), 'hello'));

        try {
            $recipients->run($dutch, static fn () => throw new \LogicException());
        } catch (\LogicException) {
        }
        self::assertSame('fr', $container->get('translator')->getLocale());
    }

    private function assertLanguage(string $expected, string $path, string $browser, int $status = 200): void
    {
        $this->client->request('GET', $path, server: ['HTTP_ACCEPT_LANGUAGE' => $browser]);
        self::assertResponseStatusCodeSame($status);
        self::assertSame($expected.'/'.$expected, $this->client->getResponse()->getContent());
    }

    private function logIn(): void
    {
        $this->client->request('POST', '/login', ['_username' => 'a@example.com', '_password' => 'secret']);
        self::assertResponseRedirects();
    }

    private function user(?string $locale = null): User
    {
        $user = (new User())->setLocale($locale);
        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
