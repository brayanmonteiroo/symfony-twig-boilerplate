<?php

declare(strict_types=1);

namespace App\Identity\Domain\Entity;

use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionHolderInterface;
use App\Identity\Infrastructure\Persistence\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
#[ORM\Index(name: 'idx_user_name_id', columns: ['name', 'id'])]
#[UniqueEntity(fields: ['email'], message: 'Este e-mail já está em uso.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorInterface, PermissionHolderInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $pendingEmail = null;

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 150)]
    private string $name = '';

    /** Caminho relativo no storage privado; nunca uma URL pública. */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $avatarPath = null;

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column]
    private bool $isActive = true;

    /** Segredo cifrado; use TotpSecretCipherInterface para ler ou gravar. */
    #[ORM\Column(length: 512, nullable: true)]
    private ?string $totpSecret = null;

    #[ORM\Column]
    private bool $isTotpEnabled = false;

    /** @var list<string> hashes dos códigos de recuperação */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    private array $recoveryCodes = [];

    /** @var Collection<int, Role> */
    #[ORM\ManyToMany(targetEntity: Role::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_roles')]
    private Collection $roles;

    public function __construct()
    {
        $this->roles = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getAvatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function setAvatarPath(?string $avatarPath): self
    {
        $this->avatarPath = $avatarPath;

        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): self
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getTotpSecret(): ?string
    {
        return $this->totpSecret;
    }

    public function setTotpSecret(?string $totpSecret): self
    {
        $this->totpSecret = $totpSecret;

        return $this;
    }

    public function isTotpEnabled(): bool
    {
        return $this->isTotpEnabled;
    }

    public function setIsTotpEnabled(bool $isTotpEnabled): self
    {
        $this->isTotpEnabled = $isTotpEnabled;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $securityRoles = ['ROLE_USER'];

        foreach ($this->roles as $role) {
            $securityRoles[] = $role->getSecurityRole();
        }

        return array_values(array_unique($securityRoles));
    }

    /** @return Collection<int, Role> */
    public function getUserRoles(): Collection
    {
        return $this->roles;
    }

    public function addRole(Role $role): self
    {
        if (!$this->roles->contains($role)) {
            $this->roles->add($role);
        }

        return $this;
    }

    public function removeRole(Role $role): self
    {
        $this->roles->removeElement($role);

        return $this;
    }

    public function addUserRole(Role $role): self
    {
        return $this->addRole($role);
    }

    public function removeUserRole(Role $role): self
    {
        return $this->removeRole($role);
    }

    /** @param iterable<Role> $roles */
    public function syncRoles(iterable $roles): self
    {
        $this->roles->clear();
        foreach ($roles as $role) {
            $this->addRole($role);
        }

        return $this;
    }

    public function hasPermission(string $permissionName): bool
    {
        foreach ($this->roles as $role) {
            if ($role->hasPermission($permissionName)) {
                return true;
            }
        }

        return false;
    }

    public function eraseCredentials(): void
    {
    }

    public function isTotpAuthenticationEnabled(): bool
    {
        return $this->isTotpEnabled && null !== $this->totpSecret && '' !== $this->totpSecret;
    }

    public function getTotpAuthenticationUsername(): string
    {
        return $this->email;
    }

    public function getTotpAuthenticationConfiguration(): ?TotpConfigurationInterface
    {
        if (null === $this->totpSecret || '' === $this->totpSecret) {
            return null;
        }

        return new TotpConfiguration($this->totpSecret, TotpConfiguration::ALGORITHM_SHA1, 30, 6);
    }

    public function getPendingEmail(): ?string
    {
        return $this->pendingEmail;
    }

    public function setPendingEmail(?string $pendingEmail): self
    {
        $this->pendingEmail = null === $pendingEmail ? null : strtolower(trim($pendingEmail));

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getRecoveryCodes(): array
    {
        return $this->recoveryCodes;
    }

    /**
     * @param list<string> $hashes
     */
    public function setRecoveryCodes(array $hashes): self
    {
        $this->recoveryCodes = $hashes;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getRoleNames(): array
    {
        $names = array_values(array_map(static fn (Role $role): string => $role->getName(), $this->roles->toArray()));
        sort($names);

        return $names;
    }

    public function hasRole(string $name): bool
    {
        return \in_array($name, $this->getRoleNames(), true);
    }

    /**
     * @return array{id: ?int, email: string, password: string}
     */
    public function __serialize(): array
    {
        return ['id' => $this->id, 'email' => $this->email, 'password' => hash('crc32c', $this->password)];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
        $this->id = \is_int($data['id'] ?? null) ? $data['id'] : null;
        $this->email = \is_string($data['email'] ?? null) ? $data['email'] : '';
        $this->password = \is_string($data['password'] ?? null) ? $data['password'] : '';
        $this->roles = new ArrayCollection();
    }
}
