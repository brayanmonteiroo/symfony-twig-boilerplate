<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Command;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\RoleDirectory;
use App\AccessControl\Domain\RoleName;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\UseCase\CreateUser;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'app:admin:create', description: 'Cria um usuário administrador.')]
final readonly class CreateAdminCommand
{
    public function __construct(
        private RoleDirectory $roles,
        private CreateUser $createUser,
        private ValidatorInterface $validator,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'E-mail do administrador')]
        string $email,
        #[Argument(description: 'Nome do administrador')]
        string $name,
    ): int {
        $role = $this->roles->findByName(RoleName::Administrator->value);
        if (null === $role) {
            $io->error('Papel administrador não encontrado. Rode app:permissions:sync antes.');

            return Command::FAILURE;
        }

        $input = new UserInput();
        $input->email = $email;
        $input->name = $name;
        $password = $io->askHidden('Senha (mínimo de 8 caracteres)');
        $input->plainPassword = \is_string($password) ? $password : null;
        $input->isVerified = true;
        $input->userRoles = [(int) $role->getId()];

        $violations = $this->validator->validate($input);
        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error(\sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage()));
            }

            return Command::FAILURE;
        }

        $user = ($this->createUser)($input, Actor::system());
        $io->success(\sprintf('Administrador %s criado.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
