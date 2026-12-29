<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle;

use Symfony\Component\Translation\TranslatableMessage;

/**
 * Turns a TranslatableMessage into something a database row can hold (its
 * message id plus a JSON-able parameter array) and back, so a text that's
 * shown later is translated into the reader's language when it's shown,
 * instead of frozen in the writer's when it was written.
 *
 * Parameters may themselves be TranslatableMessages (an item's name, say):
 * those are stored as a nested {"@trans", "@domain", "@parameters"} array and
 * come back as TranslatableMessages, which Symfony translates as part of the
 * outer message. The outer message's own domain is only stored, as a
 * "@domain" parameter, when it isn't the default one.
 */
final class StoredMessage
{
    public const string DOMAIN = 'messages';

    private const string TRANS = '@trans';
    private const string TRANS_DOMAIN = '@domain';
    private const string TRANS_PARAMETERS = '@parameters';

    /**
     * A plain string is a message id of the default domain.
     *
     * @return array{0: string, 1: array<string, mixed>}
     *
     * @throws \InvalidArgumentException when a parameter can't be stored
     */
    public static function encode(string|TranslatableMessage $text): array
    {
        if (\is_string($text)) {
            return [$text, []];
        }

        $parameters = self::encodeParameters($text->getParameters());
        if (!\in_array($text->getDomain(), [null, self::DOMAIN], true)) {
            $parameters[self::TRANS_DOMAIN] = $text->getDomain();
        }

        return [$text->getMessage(), $parameters];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public static function decode(string $message, array $parameters = []): TranslatableMessage
    {
        $domain = $parameters[self::TRANS_DOMAIN] ?? self::DOMAIN;
        unset($parameters[self::TRANS_DOMAIN]);

        return new TranslatableMessage($message, self::decodeParameters($parameters), $domain);
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    private static function encodeParameters(array $parameters): array
    {
        $encoded = [];
        foreach ($parameters as $key => $value) {
            $encoded[$key] = match (true) {
                $value instanceof TranslatableMessage => [
                    self::TRANS => $value->getMessage(),
                    self::TRANS_DOMAIN => $value->getDomain(),
                    self::TRANS_PARAMETERS => self::encodeParameters($value->getParameters()),
                ],
                $value instanceof \Stringable => (string) $value,
                \is_scalar($value) || null === $value => $value,
                default => throw new \InvalidArgumentException(\sprintf('Parameter "%s" can\'t be stored: %s.', $key, get_debug_type($value))),
            };
        }

        return $encoded;
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    private static function decodeParameters(array $parameters): array
    {
        $decoded = [];
        foreach ($parameters as $key => $value) {
            $decoded[$key] = \is_array($value) && isset($value[self::TRANS])
                ? new TranslatableMessage($value[self::TRANS], self::decodeParameters($value[self::TRANS_PARAMETERS] ?? []), $value[self::TRANS_DOMAIN] ?? null)
                : $value;
        }

        return $decoded;
    }
}
