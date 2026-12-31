<?php

declare(strict_types=1);

namespace App\Audit\Presentation\Live;

use App\AccessControl\Domain\PermissionName;
use App\Audit\Infrastructure\Persistence\AuditLogRepository;
use App\Shared\Application\PaginatedResult;
use App\Twig\Live\PaginatesTrait;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'AuditsTable', template: 'components/AuditsTable.html.twig')]
#[IsGranted(PermissionName::AuditsView->value)]
final class AuditsTable
{
    use DefaultActionTrait;
    use PaginatesTrait;

    private const int PER_PAGE = 15;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $q = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $actionFilter = '';

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    public function __construct(
        private readonly AuditLogRepository $auditLogRepository,
    ) {
    }

    /**
     * @return PaginatedResult<\App\Audit\Domain\Entity\AuditLog>
     */
    public function getResult(): PaginatedResult
    {
        return $this->auditLogRepository->searchPaginated(
            $this->normalizedQuery(),
            $this->normalizedActionFilter(),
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
        return null !== $this->normalizedQuery() || null !== $this->normalizedActionFilter();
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
        $this->actionFilter = '';
        $this->page = 1;
    }

    private function normalizedQuery(): ?string
    {
        $q = trim($this->q);

        return '' === $q ? null : $q;
    }

    private function normalizedActionFilter(): ?string
    {
        $action = trim($this->actionFilter);

        return '' === $action ? null : $action;
    }
}
