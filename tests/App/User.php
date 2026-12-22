<?php

declare(strict_types=1);

namespace Stijnhau\LocaleBundle\Tests\App;

use Doctrine\ORM\Mapping as ORM;
use Stijnhau\LocaleBundle\Model\LocaleTrait;
use Stijnhau\LocaleBundle\Model\LocaleUserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
class User implements UserInterface, PasswordAuthenticatedUserInterface, LocaleUserInterface
{
    use LocaleTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $email = 'a@example.com';

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function getPassword(): string
    {
        return 'secret';
    }
}
