<?php

declare(strict_types=1);

namespace App\Identity\Application\Dto;

use App\AccessControl\Domain\Entity\Role;
use App\Identity\Application\Validation\UniqueEmail;
use App\Identity\Domain\Entity\User;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEmail]
final class UserInput implements EmailInputInterface
{
    public ?int $id = null;

    #[Assert\NotBlank(message: 'Informe o nome.')]
    #[Assert\Length(max: 150)]
    public string $name = '';

    #[Assert\NotBlank(message: 'Informe o e-mail.')]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\When(expression: 'this.id === null', constraints: [new Assert\NotBlank(message: 'Informe a senha.')])]
    #[Assert\Length(min: 8, max: 4096, minMessage: 'A senha deve ter pelo menos {{ limit }} caracteres.')]
    public ?string $plainPassword = null;

    public bool $isActive = true;

    public bool $isVerified = false;

    public bool $sendVerification = false;

    /** @var list<int> */
    public array $userRoles = [];

    public static function fromUser(User $user): self
    {
        $input = new self();
        $input->id = $user->getId();
        $input->name = $user->getName();
        $input->email = $user->getEmail();
        $input->isActive = $user->isActive();
        $input->isVerified = $user->isVerified();
        $input->userRoles = array_values(array_map(static fn (Role $r): int => (int) $r->getId(), $user->getUserRoles()->toArray()));

        return $input;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getUserId(): ?int
    {
        return $this->id;
    }
}
