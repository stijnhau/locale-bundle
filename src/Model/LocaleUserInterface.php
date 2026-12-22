<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Model;

/** A user whose language is remembered; LocaleTrait has it all. */
interface LocaleUserInterface
{
    /** The language they picked; null follows their browser. */
    public function getLocale(): ?string;

    public function setLocale(?string $locale): static;
}
