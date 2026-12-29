# StijnhauLocaleBundle

Language switcher for Symfony apps. Shared by [CityWars](https://github.com/stijnhau/CityWars), [Crime-Life](https://github.com/stijnhau/Crime-life) and [F1Manager](https://github.com/stijnhau/F1Manager).

Each page is in the first of these that the app speaks:

1. the language saved on the signed-in user's account;
2. the one picked this session, by a guest too;
3. the best match for the browser's `Accept-Language` header;
4. `framework.default_locale`.

Error pages as well, including a 404 for a page that doesn't exist.

| Piece | What it does |
|---|---|
| `/locale/{locale}` | Switches the language, in the session and on the account, and goes back to the page the visitor came from |
| `EventListener\LocaleListener` | Picks the language of each request |
| `Model\LocaleTrait` | The user's `locale` column |
| `Locales` | The languages on offer, and `forUser()` for mails and notifications |
| `RecipientTranslator` | Translates for someone else, in their language |
| `StoredMessage` | Keeps a text in the database untranslated, for a reader who comes later |
| `available_locales()` | Twig function, `code => name`, each language named in itself (Français) |

The buttons, links or dropdown stay in the app.

## Install

```bash
composer require stijnhau/locale-bundle
```

Without Flex, register `Stijnhau\LocaleBundle\StijnhauLocaleBundle` in `config/bundles.php`.

The bundle has no configuration of its own; it offers the languages of the framework:

```yaml
# config/packages/translation.yaml
framework:
    default_locale: en
    enabled_locales: [en, fr, nl]
```

Leave `framework.set_locale_from_accept_language` off: it would overrule what the visitor picked.

```yaml
# config/routes/stijnhau_locale.yaml
stijnhau_locale:
    resource: '@StijnhauLocaleBundle/config/routes.php'
```

If `access_control` closes the whole site, open the switch to guests:

```yaml
# config/packages/security.yaml
- { path: ^/locale/, roles: PUBLIC_ACCESS }
```

The user:

```php
use Stijnhau\LocaleBundle\Model\LocaleTrait;
use Stijnhau\LocaleBundle\Model\LocaleUserInterface;

class User implements UserInterface, LocaleUserInterface
{
    use LocaleTrait;
}
```

Then `bin/console make:migration`: it adds a nullable `locale` column. Null follows the browser.

## The switcher

```twig
{% for code, name in available_locales() %}
    <a href="{{ path('stijnhau_locale_switch', {locale: code}) }}" lang="{{ code }}" title="{{ name }}"
        {%- if code == app.request.locale %} aria-current="true"{% endif %}>{{ code|upper }}</a>
{% endfor %}
```

Going back relies on the `Referer` header; with a `Referrer-Policy` of `no-referrer` everyone lands on `/`.

## Writing to someone else

A mail or push notification is often sent from a page of another user, or from a worker. Use the recipient's language:

```php
$locale = $this->locales->forUser($recipient); // Stijnhau\LocaleBundle\Locales
$subject = $this->translator->trans('mail.subject', locale: $locale);
```

Or have `RecipientTranslator` do it. `run()` switches the translator, the router and Twig, and switches back afterwards:

```php
$text = $this->recipientTranslator->trans($recipient, new TranslatableMessage('mail.subject'));

$this->recipientTranslator->run($recipient, function () use ($recipient): void {
    // everything in here is in the recipient's language
});
```

The language is only switched while that code runs. A `TemplatedEmail` that a Messenger worker sends is rendered later, so put the language on the mail itself:

```php
$locale = $this->locales->forUser($recipient);
$email->subject($this->translator->trans('mail.subject', locale: $locale))->locale($locale);
```

For someone who never picked a language, `forUser()` gives the default one and `RecipientTranslator` the current one: the request's, or the default in a worker.

## Texts that are read later

A text saved for later (a news item, a line in a digest) should be in the language of whoever reads it. `StoredMessage` splits a `TranslatableMessage` into a message id and parameters, for a string and a JSON column, and puts it back together:

```php
[$this->body, $this->parameters] = StoredMessage::encode($text);

return StoredMessage::decode($this->body, $this->parameters); // {{ item.message|trans }}
```

Parameters can be texts, numbers, booleans, null, `Stringable` objects and other `TranslatableMessage`s. Anything else, such as a date, is refused with an `InvalidArgumentException`. The parameter name `@domain` is taken: it holds the text's domain when that isn't `messages`.

## Pages with their own language

A route with `{_locale}` in its path keeps that language, and a `stateless` route the default one, so both can be cached for everyone.

## Tests

```bash
composer install
vendor/bin/phpunit
```
