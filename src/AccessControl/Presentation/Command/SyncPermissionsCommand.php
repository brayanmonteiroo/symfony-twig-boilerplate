<?php

declare(strict_types=1);

namespace App\AccessControl\Presentation\Command;

use App\AccessControl\Application\UseCase\SyncPermissions;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:permissions:sync', description: 'Sincroniza o catálogo de permissões com o banco.')]
final readonly class SyncPermissionsCommand
{
    public function __construct(
        private SyncPermissions $syncPermissions,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $role = ($this->syncPermissions)();
        $io->success(\sprintf('%d permissões sincronizadas para o papel "%s".', $role->getPermissions()->count(), $role->getName()));

        return Command::SUCCESS;
    }
}
