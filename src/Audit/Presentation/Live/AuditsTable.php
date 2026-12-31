<?php

declare(strict_types=1);

namespace App\Audit\Presentation\Live;

use App\AccessControl\Domain\PermissionName;
use App\Audit\Infrastructure\Persistence\AuditLogRepository;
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

#[AsLiveComponent(name: 'AuditsTable', template: 'components/AuditsTable.html.twig')]
#[IsGranted(PermissionName::AuditsView->value)]
final class AuditsTable
{
    use DefaultActionTrait;
    use PaginatesTrait;
    use SortsTrait;

    private const int PER_PAGE = 15;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $q = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $actionFilter = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $actor = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $entity = '';

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $sort = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $direction = '';

    public function __construct(
        private readonly AuditLogRepository $auditLogRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /** @return array<string, 'asc'|'desc'> */
    protected function sortColumns(): array
    {
        return [
            'createdAt' => 'desc',
            'action' => 'asc',
            'entity' => 'asc',
            'actor' => 'asc',
        ];
    }

    protected function defaultSort(): string
    {
        return 'createdAt';
    }

    protected function defaultDirection(): string
    {
        return 'desc';
    }

    /**
     * @return list<string>
     */
    public function getEntityChoices(): array
    {
        return $this->auditLogRepository->distinctEntityTypes();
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
            $this->getCurrentSort(),
            $this->getCurrentDirection(),
            $this->normalizedActor(),
            $this->normalizedEntity(),
        );
    }

    public function resetPage(): void
    {
        $this->page = 1;
    }

    public function isFiltered(): bool
    {
        return null !== $this->normalizedQuery()
            || null !== $this->normalizedActionFilter()
            || null !== $this->normalizedActor()
            || null !== $this->normalizedEntity()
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
        return new RedirectResponse($this->urlGenerator->generate('admin_audits_index'));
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

    private function normalizedActor(): ?string
    {
        $actor = trim($this->actor);

        return '' === $actor ? null : $actor;
    }

    private function normalizedEntity(): ?string
    {
        $entity = trim($this->entity);

        return '' === $entity ? null : $entity;
    }
}
