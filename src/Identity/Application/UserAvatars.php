<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidAvatar;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class UserAvatars
{
    public function __construct(
        #[Target('default.storage')]
        private FilesystemOperator $storage,
        private LoggerInterface $logger,
    ) {
    }

    public function store(User $user, UploadedFile $file): string
    {
        $id = $user->getId();
        if (null === $id) {
            throw new InvalidAvatar('Não foi possível salvar a foto.');
        }

        $image = AvatarImage::inspect($file);
        $path = AvatarPath::generate($id, $image['extension']);

        try {
            $this->storage->write($path, $image['contents']);
        } catch (FilesystemException) {
            throw new InvalidAvatar('Não foi possível salvar a foto.');
        }

        return $path;
    }

    /**
     * @return resource
     */
    public function readStream(User $user)
    {
        $path = $user->getAvatarPath();
        $id = $user->getId();
        if (null === $id || !AvatarPath::isOwnedBy($path, $id) || null === $path) {
            throw new InvalidAvatar('Foto não encontrada.');
        }

        try {
            if (!$this->storage->fileExists($path)) {
                throw new InvalidAvatar('Foto não encontrada.');
            }
            $stream = $this->storage->readStream($path);
        } catch (FilesystemException) {
            throw new InvalidAvatar('Foto não encontrada.');
        }

        if (!\is_resource($stream)) {
            throw new InvalidAvatar('Foto não encontrada.');
        }

        return $stream;
    }

    public function deleteOwned(?string $path, ?int $userId): void
    {
        if (null === $path || null === $userId || !AvatarPath::isOwnedBy($path, $userId)) {
            return;
        }

        try {
            if ($this->storage->fileExists($path)) {
                $this->storage->delete($path);
            }
        } catch (FilesystemException) {
            $this->logger->error('Não foi possível apagar o avatar do usuário {id}.', ['id' => $userId]);
        }
    }
}
