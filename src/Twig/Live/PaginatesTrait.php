<?php

declare(strict_types=1);

namespace App\Twig\Live;

use App\Shared\Application\PaginatedResult;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;

/**
 * Navegação usada por <twig:Ui:Navigation:Pagination live />.
 */
trait PaginatesTrait
{
    /**
     * @return PaginatedResult<object>
     */
    abstract public function getResult(): PaginatedResult;

    #[LiveAction]
    public function goToPage(#[LiveArg] int $page): void
    {
        $this->page = max(1, min($this->getResult()->totalPages(), $page));
    }
}
