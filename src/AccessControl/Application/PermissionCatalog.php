<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Domain\PermissionName;

/**
 * Mantenha os grupos na mesma ordem da sidebar.
 */
final class PermissionCatalog
{
    /**
     * @return array<string, list<PermissionName>>
     */
    public function groups(): array
    {
        return [
            'Painel' => [
                PermissionName::DashboardView,
                PermissionName::DashboardSidebar,
            ],
            'Usuários' => [
                PermissionName::UsersView,
                PermissionName::UsersShow,
                PermissionName::UsersCreate,
                PermissionName::UsersUpdate,
                PermissionName::UsersDelete,
                PermissionName::UsersSidebar,
            ],
            'Papéis' => [
                PermissionName::RolesView,
                PermissionName::RolesShow,
                PermissionName::RolesCreate,
                PermissionName::RolesUpdate,
                PermissionName::RolesDelete,
                PermissionName::RolesSidebar,
            ],
            'Auditorias' => [
                PermissionName::AuditsView,
                PermissionName::AuditsSidebar,
            ],
            'Messenger' => [
                PermissionName::MessengerView,
                PermissionName::MessengerManage,
                PermissionName::MessengerSidebar,
            ],
            'Template' => [
                PermissionName::TemplateView,
                PermissionName::TemplateSidebar,
            ],
        ];
    }

    /**
     * @return list<PermissionName>
     */
    public function all(): array
    {
        return PermissionName::cases();
    }
}
