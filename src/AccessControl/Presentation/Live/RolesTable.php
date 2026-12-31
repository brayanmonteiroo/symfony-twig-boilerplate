<?php

declare(strict_types=1);

namespace App\AccessControl\Presentation\Live;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Infrastructure\Persistence\PermissionRepository;
use App\AccessControl\Infrastructure\Persistence\RoleRepository;
use App\Shared\Application\PaginatedResult;
use App\Twig\Live\PaginatesTrait;
use App\Twig\Live\SortsTrait;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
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
    use SortsTrait;

    private const int PER_PAGE = 15;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $q = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $identifier = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $permission = '';

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $sort = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $direction = '';

    public function __construct(
        private readonly RoleRepository $roleRepository,
        private readonly PermissionRepository $permissionRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @return list<Permission>
     */
    public function getPermissionChoices(): array
    {
        return $this->permissionRepository->findAllOrdered();
    }

    /** @return array<string, 'asc'|'desc'> */
    protected function sortColumns(): array
    {
        return [
            'label' => 'asc',
            'name' => 'asc',
            'permissions' => 'desc',
        ];
    }

    protected function defaultSort(): string
    {
        return 'label';
    }

    protected function defaultDirection(): string
    {
        return 'asc';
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
            $this->getCurrentSort(),
            $this->getCurrentDirection(),
            $this->normalizedIdentifier(),
            $this->normalizedPermission(),
        );
    }

    public function resetPage(): void
    {
        $this->page = 1;
    }

    public function isFiltered(): bool
    {
        return null !== $this->normalizedQuery()
            || null !== $this->normalizedIdentifier()
            || null !== $this->normalizedPermission()
            || $this->hasCustomSort();
    }

    #[LiveAction]
    public function filter(): void
    {
        $this->resetPage();
    }

    #[LiveAction]
    public function clearFilters(): RedirectResponse
    {
        return new RedirectResponse($this->urlGenerator->generate('admin_roles_index'));
    }

    private function normalizedQuery(): ?string
    {
        $q = trim($this->q);

        return '' === $q ? null : $q;
    }

    private function normalizedIdentifier(): ?string
    {
        $identifier = trim($this->identifier);

        return '' === $identifier ? null : $identifier;
    }

    private function normalizedPermission(): ?int
    {
        return ctype_digit($this->permission) ? (int) $this->permission : null;
    }
}
