<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Infrastructure\Persistence\RoleRepository;
use App\Shared\Application\PaginatedResult;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted(PermissionName::RolesView->value)]
final class RolesTable
{
    use DefaultActionTrait;

    private const int PER_PAGE = 15;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $q = '';

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    public function __construct(
        private readonly RoleRepository $roleRepository,
    ) {
    }

    /**
     * @return PaginatedResult<\App\AccessControl\Domain\Entity\Role>
     */
    public function getResult(): PaginatedResult
    {
        return $this->roleRepository->searchPaginated(
            $this->normalizedQuery(),
            max(1, $this->page),
            self::PER_PAGE,
        );
    }

    public function resetPage(): void
    {
        $this->page = 1;
    }

    public function isFiltered(): bool
    {
        return null !== $this->normalizedQuery();
    }

    #[LiveAction]
    public function filter(): void
    {
        $this->resetPage();
    }

    #[LiveAction]
    public function clearFilters(): void
    {
        $this->q = '';
        $this->page = 1;
    }

    #[LiveAction]
    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    #[LiveAction]
    public function nextPage(): void
    {
        $this->page = min($this->getResult()->totalPages(), $this->page + 1);
    }

    private function normalizedQuery(): ?string
    {
        $q = trim($this->q);

        return '' === $q ? null : $q;
    }
}
