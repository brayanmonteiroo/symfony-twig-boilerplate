<?php

declare(strict_types=1);

namespace App\Shared\Application;

interface TransactionRunnerInterface
{
    /**
     * Executa a operação de forma atômica. Despache mensagens depois que ela retornar.
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    public function run(callable $operation): mixed;
}
