# AGENTS.md

Boilerplate Symfony 8.1 modular (Twig server-rendered). Sem Inertia, sem SPA, sem Tailwind/Bootstrap.

## Arquitetura de módulos

```
src/
  Shared/          # health, home, mensagens, scheduler, ProcessedMessage
  Identity/        # User, auth, reset password, perfil, 2FA
  AccessControl/   # Role, Permission, enums, PermissionCatalog, PermissionVoter
  Audit/           # AuditLog + AuditRecorder
  AdminShell/      # Dashboard + MessengerMonitorController
```

Cada módulo segue: `Domain/` · `Application/` · `Infrastructure/` · `Presentation/`.

`src/Kernel.php` permanece na raiz.

## Convenções

- `declare(strict_types=1);` em todo PHP.
- Controllers finos com `#[Route]` e `#[IsGranted('permission.slug')]`.
- Autorização por **permissões** (slugs), não só `ROLE_*`. O voter é `PermissionVoter`.
- UI em **português (pt_BR)**. Locale padrão: `pt_BR`.
- CSS próprio em `assets/styles/` com tokens light/dark (`data-theme`).
- UI admin via Twig Components (`PageHeader`, `Panel`, `EmptyState`, `DataTable`, `Pagination`) + Live Components nas indexes.
- Ícones: `symfony/ux-icons` (Heroicons; SVGs em `assets/icons/`).
- Stimulus: `theme`, `confirm`, `toast`, `sidebar`, `dropdown`.
- Forms Symfony + Twig. Sem Inertia/React/Vue.
- Auditoria via `AuditRecorder` nos CRUDs de User/Role.
- Messenger: transporte Redis `async`, falhas em Doctrine; Monitor Zenstruck em `/admin/messenger` exige `messenger.view`.

## Docker

```bash
docker compose -f compose.dev.yaml up -d --build
docker compose -f compose.dev.yaml exec workspace bash
```

Serviços: `nginx`, `php-fpm`, `workspace`, `postgres`, `redis`, `messenger-worker`, `scheduler`, `mailpit`.

## Comandos

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
# banco de teste (isolado do dev):
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
composer lint:check
composer test
composer ci
```

Seed: `admin@example.com` / `password` (papel Administrator com todas as permissões).

Sessão em Redis (`REDIS_URL`). Testes usam `symfony_twig_testing` — nunca o DB de desenvolvimento.

## O que não fazer

- Não introduzir Inertia, SPA frontend, Tailwind ou Bootstrap. Live Components (Symfony UX) ok para listas/filtros.
- Não colocar entidades de volta em `src/Entity/` genérico (exceto se for Shared explícito).
- Não expor registro público; usuários são criados no admin.
- Não commitar segredos; use `.env` só para defaults e `.env.local` para overrides.

## Flex / pacotes

Prefira `composer require` + recipe Flex. `extra.symfony.allow-contrib` está `true`.
Consulte `composer.json` / `symfony.lock` antes de assumir pacotes.
