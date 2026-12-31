<?php

declare(strict_types=1);

namespace App\Identity\Application\Dto;

use App\Identity\Application\Validation\UniqueEmail;
use App\Identity\Domain\Entity\User;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEmail]
final class ProfileInput implements EmailInputInterface
{
    public ?int $id = null;

    #[Assert\NotBlank(message: 'Informe o nome.')]
    #[Assert\Length(max: 150)]
    public string $name = '';

    #[Assert\NotBlank(message: 'Informe o e-mail.')]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    public ?string $currentPassword = null;

    public static function fromUser(User $user): self
    {
        $input = new self();
        $input->id = $user->getId();
        $input->name = $user->getName();
        $input->email = $user->getEmail();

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
