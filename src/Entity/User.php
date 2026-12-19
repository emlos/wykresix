<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Scheb\TwoFactorBundle\Model\TrustedDeviceInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\UniqueConstraint(name: 'uniq_app_user_google_id', columns: ['google_id'])]
#[UniqueEntity('email', message: 'Ten adres e-mail jest już używany.')]
#[UniqueEntity('username', message: 'Ta nazwa użytkownika jest już zajęta.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, TrustedDeviceInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Podaj imię.')]
    #[Assert\Length(max: 100, maxMessage: 'Imię może mieć najwyżej 100 znaków.')]
    private string $firstName = '';

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'Nazwisko może mieć najwyżej 100 znaków.')]
    private ?string $lastName = null;

    #[ORM\Column(length: 254, unique: true)]
    #[Assert\NotBlank(message: 'Podaj adres e-mail.')]
    #[Assert\Email(message: 'Podaj poprawny adres e-mail.')]
    #[Assert\Length(max: 254, maxMessage: 'Adres e-mail może mieć najwyżej 254 znaki.')]
    private string $email = '';

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Podaj nazwę użytkownika.')]
    #[Assert\Length(max: 180, maxMessage: 'Nazwa użytkownika może mieć najwyżej 180 znaków.')]
    private string $username = '';

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $googleId = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(options: ['default' => false])]
    private bool $twoFactorEnabled = false;

    #[ORM\Column(options: ['default' => 0])]
    private int $trustedTokenVersion = 0;

    //data zalozenia konta
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = strtolower($email);
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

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
        return $this->password;
    }

    public function hasLocalPassword(): bool
    {
        return $this->password !== '';
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function setGoogleId(string $googleId): void
    {
        $this->googleId = $googleId;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function isTwoFactorEnabled(): bool
    {
        return $this->twoFactorEnabled;
    }

    public function setTwoFactorEnabled(bool $enabled): void
    {
        $this->twoFactorEnabled = $enabled;
        $this->invalidateTrustedDevices();
    }

    public function getTrustedTokenVersion(): int
    {
        return $this->trustedTokenVersion;
    }

    public function invalidateTrustedDevices(): void
    {
        ++$this->trustedTokenVersion;
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    public function eraseCredentials(): void
    {
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }
}
