<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Application\AfterCommit;
use App\Shared\Application\TransactionRunnerInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineTransactionRunner implements TransactionRunnerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AfterCommit $afterCommit,
    ) {
    }

    public function run(callable $operation): mixed
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        $this->afterCommit->begin();

        try {
            $result = $operation();
            $this->entityManager->flush();
            $connection->commit();
        } catch (\DomainException $e) {
            // Regras de negócio são verificadas antes de alterar entidades.
            $connection->rollBack();
            $this->afterCommit->rollback();

            throw $e;
        } catch (\Throwable $e) {
            $this->entityManager->close();
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $this->afterCommit->rollback();

            throw $e;
        }

        $this->afterCommit->commit();

        return $result;
    }
}
