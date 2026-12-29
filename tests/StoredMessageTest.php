<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stijnhau\LocaleBundle\StoredMessage;
use Symfony\Component\Translation\TranslatableMessage;

final class StoredMessageTest extends TestCase
{
    /**
     * @param array<string, mixed> $parameters
     */
    #[DataProvider('messages')]
    public function testATextSurvivesTheDatabase(string|TranslatableMessage $text, array $parameters, TranslatableMessage $read): void
    {
        [$message, $stored] = StoredMessage::encode($text);
        self::assertSame($parameters, $stored);
        self::assertEquals($read, StoredMessage::decode($message, json_decode(json_encode($stored, \JSON_THROW_ON_ERROR), true, flags: \JSON_THROW_ON_ERROR)));
    }

    public static function messages(): iterable
    {
        yield 'a string' => ['Hi', [], new TranslatableMessage('Hi', [], 'messages')];
        yield 'no domain' => [new TranslatableMessage('Hi %name%', ['%name%' => 'Bo', '%n%' => 3]), ['%name%' => 'Bo', '%n%' => 3], new TranslatableMessage('Hi %name%', ['%name%' => 'Bo', '%n%' => 3], 'messages')];
        yield 'another domain' => [new TranslatableMessage('Hi', ['%n%' => null], 'mail'), ['%n%' => null, '@domain' => 'mail'], new TranslatableMessage('Hi', ['%n%' => null], 'mail')];
        $nested = new TranslatableMessage('Won %item%', ['%item%' => new TranslatableMessage('%color% car', ['%color%' => new TranslatableMessage('red')], 'items')], 'messages');
        yield 'texts in a text' => [$nested, ['%item%' => ['@trans' => '%color% car', '@domain' => 'items', '@parameters' => ['%color%' => ['@trans' => 'red', '@domain' => null, '@parameters' => []]]]], $nested];
        $name = new class implements \Stringable {
            public function __toString(): string
            {
                return 'Bo';
            }
        };
        yield 'a stringable' => [new TranslatableMessage('Hi', ['%name%' => $name]), ['%name%' => 'Bo'], new TranslatableMessage('Hi', ['%name%' => 'Bo'], 'messages')];
    }

    public function testAParameterThatCantBeStoredIsRefused(): void
    {
        $this->expectExceptionMessage('Parameter "%when%" can\'t be stored: DateTimeImmutable.');
        StoredMessage::encode(new TranslatableMessage('Hi', ['%when%' => new \DateTimeImmutable()]));
    }
}
