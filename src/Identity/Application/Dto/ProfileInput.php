<?php

declare(strict_types=1);

namespace App\Identity\Application\Dto;

use App\Identity\Application\Validation\UniqueEmail;
use App\Identity\Domain\Entity\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;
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

    #[Assert\Image(
        maxSize: '2M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        maxWidth: 4096,
        maxHeight: 4096,
        mimeTypesMessage: 'Envie uma imagem JPEG, PNG ou WebP.',
        maxSizeMessage: 'A foto deve ter no máximo 2 MB.',
        maxWidthMessage: 'A foto deve ter no máximo 4096 pixels de largura.',
        maxHeightMessage: 'A foto deve ter no máximo 4096 pixels de altura.',
    )]
    public ?UploadedFile $avatar = null;

    public bool $removeAvatar = false;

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
