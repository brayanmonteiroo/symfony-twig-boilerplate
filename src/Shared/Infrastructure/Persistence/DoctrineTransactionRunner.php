<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Application\TransactionRunnerInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineTransactionRunner implements TransactionRunnerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function run(callable $operation): mixed
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $result = $operation();
            $this->entityManager->flush();
            $connection->commit();

            return $result;
        } catch (\DomainException $e) {
            // Regras de negócio são verificadas antes de alterar entidades.
            $connection->rollBack();

            throw $e;
        } catch (\Throwable $e) {
            $this->entityManager->close();
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $e;
        }
    }
}
