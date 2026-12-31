<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Live;

use App\AccessControl\Application\RoleDirectory;
use App\AccessControl\Domain\PermissionName;
use App\Identity\Infrastructure\Persistence\UserRepository;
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

#[AsLiveComponent(name: 'UsersTable', template: 'components/UsersTable.html.twig')]
#[IsGranted(PermissionName::UsersView->value)]
final class UsersTable
{
    use DefaultActionTrait;
    use PaginatesTrait;
    use SortsTrait;

    private const int PER_PAGE = 15;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $q = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $active = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $verified = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $role = '';

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $sort = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $direction = '';

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly RoleDirectory $roleDirectory,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function getRoleChoices(): array
    {
        return $this->roleDirectory->allChoices();
    }

    /** @return array<string, 'asc'|'desc'> */
    protected function sortColumns(): array
    {
        return [
            'name' => 'asc',
            'email' => 'asc',
            'active' => 'desc',
            'roles' => 'asc',
        ];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function defaultDirection(): string
    {
        return 'asc';
    }

    /**
     * @return PaginatedResult<\App\Identity\Domain\Entity\User>
     */
    public function getResult(): PaginatedResult
    {
        return $this->userRepository->searchPaginated(
            $this->normalizedQuery(),
            $this->normalizedActive(),
            max(1, $this->page),
            self::PER_PAGE,
            $this->getCurrentSort(),
            $this->getCurrentDirection(),
            $this->normalizedVerified(),
            $this->normalizedRole(),
        );
    }

    public function resetPage(): void
    {
        $this->page = 1;
    }

    public function isFiltered(): bool
    {
        return null !== $this->normalizedQuery()
            || null !== $this->normalizedActive()
            || null !== $this->normalizedVerified()
            || null !== $this->normalizedRole()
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
        return new RedirectResponse($this->urlGenerator->generate('admin_users_index'));
    }

    private function normalizedQuery(): ?string
    {
        $q = trim($this->q);

        return '' === $q ? null : $q;
    }

    private function normalizedActive(): ?bool
    {
        return $this->normalizedFlag($this->active);
    }

    private function normalizedVerified(): ?bool
    {
        return $this->normalizedFlag($this->verified);
    }

    private function normalizedRole(): ?int
    {
        return ctype_digit($this->role) ? (int) $this->role : null;
    }

    private function normalizedFlag(string $value): ?bool
    {
        return match ($value) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
