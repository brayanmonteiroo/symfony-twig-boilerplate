<?php

declare(strict_types=1);

namespace App\AccessControl\Presentation\Live;

use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Infrastructure\Persistence\RoleRepository;
use App\Shared\Application\PaginatedResult;
use App\Twig\Live\PaginatesTrait;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'RolesTable', template: 'components/RolesTable.html.twig')]
#[IsGranted(PermissionName::RolesView->value)]
final class RolesTable
{
    use DefaultActionTrait;
    use PaginatesTrait;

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
     * @return PaginatedResult<\App\AccessControl\Application\Dto\RoleListItem>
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

    private function normalizedQuery(): ?string
    {
        $q = trim($this->q);

        return '' === $q ? null : $q;
    }
}
