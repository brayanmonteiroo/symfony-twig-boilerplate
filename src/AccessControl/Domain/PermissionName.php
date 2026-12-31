<?php

declare(strict_types=1);

namespace App\AccessControl\Domain;

enum PermissionName: string
{
    case DashboardView = 'dashboard.view';
    case DashboardSidebar = 'dashboard.sidebar';

    case UsersView = 'users.view';
    case UsersShow = 'users.show';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDelete = 'users.delete';
    case UsersSidebar = 'users.sidebar';

    case RolesView = 'roles.view';
    case RolesShow = 'roles.show';
    case RolesCreate = 'roles.create';
    case RolesUpdate = 'roles.update';
    case RolesDelete = 'roles.delete';
    case RolesSidebar = 'roles.sidebar';

    case AuditsView = 'audits.view';
    case AuditsSidebar = 'audits.sidebar';

    case MessengerView = 'messenger.view';
    case MessengerManage = 'messenger.manage';
    case MessengerSidebar = 'messenger.sidebar';

    case TemplateView = 'template.view';
    case TemplateSidebar = 'template.sidebar';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'Ver painel',
            self::DashboardSidebar => 'Menu painel',
            self::UsersView => 'Listar usuários',
            self::UsersShow => 'Ver usuário',
            self::UsersCreate => 'Criar usuário',
            self::UsersUpdate => 'Editar usuário',
            self::UsersDelete => 'Excluir usuário',
            self::UsersSidebar => 'Menu usuários',
            self::RolesView => 'Listar papéis',
            self::RolesShow => 'Ver papel',
            self::RolesCreate => 'Criar papel',
            self::RolesUpdate => 'Editar papel',
            self::RolesDelete => 'Excluir papel',
            self::RolesSidebar => 'Menu papéis',
            self::AuditsView => 'Listar auditorias',
            self::AuditsSidebar => 'Menu auditorias',
            self::MessengerView => 'Ver messenger',
            self::MessengerManage => 'Gerenciar messenger',
            self::MessengerSidebar => 'Menu messenger',
            self::TemplateView => 'Ver template',
            self::TemplateSidebar => 'Menu template',
        };
    }
}
