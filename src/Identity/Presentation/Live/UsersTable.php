<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Live;

use App\AccessControl\Domain\PermissionName;
use App\Identity\Infrastructure\Persistence\UserRepository;
use App\Shared\Application\PaginatedResult;
use App\Twig\Live\PaginatesTrait;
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

    private const int PER_PAGE = 15;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $q = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $active = '';

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    public function __construct(
        private readonly UserRepository $userRepository,
    ) {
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
        );
    }

    public function resetPage(): void
    {
        $this->page = 1;
    }

    public function isFiltered(): bool
    {
        return null !== $this->normalizedQuery() || null !== $this->normalizedActive();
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
        $this->active = '';
        $this->page = 1;
    }

    private function normalizedQuery(): ?string
    {
        $q = trim($this->q);

        return '' === $q ? null : $q;
    }

    private function normalizedActive(): ?bool
    {
        return match ($this->active) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
