<?php

declare(strict_types=1);

namespace App\Twig\Live;

use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;

/**
 * Clique no título da tabela, usado por <twig:Ui:Data:SortHeader />.
 *
 * @property string $sort
 * @property string $direction
 * @property int    $page
 */
trait SortsTrait
{
    /**
     * @return array<string, 'asc'|'desc'> coluna pública => direção no primeiro clique
     */
    abstract protected function sortColumns(): array;

    abstract protected function defaultSort(): string;

    abstract protected function defaultDirection(): string;

    public function getCurrentSort(): string
    {
        return isset($this->sortColumns()[$this->sort]) ? $this->sort : $this->defaultSort();
    }

    public function getCurrentDirection(): string
    {
        $direction = strtolower($this->direction);

        return \in_array($direction, ['asc', 'desc'], true) && isset($this->sortColumns()[$this->sort])
            ? $direction
            : $this->defaultDirection();
    }

    public function hasCustomSort(): bool
    {
        return $this->getCurrentSort() !== $this->defaultSort()
            || $this->getCurrentDirection() !== $this->defaultDirection();
    }

    #[LiveAction]
    public function sortColumn(#[LiveArg] string $column): void
    {
        $columns = $this->sortColumns();
        if (!isset($columns[$column])) {
            return;
        }

        if ($this->getCurrentSort() === $column) {
            $this->sort = $column;
            $this->direction = 'asc' === $this->getCurrentDirection() ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->direction = $columns[$column];
        }

        $this->page = 1;
    }
}
