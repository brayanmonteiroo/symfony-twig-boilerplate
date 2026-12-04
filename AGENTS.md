# AGENTS.md

Boilerplate Symfony 8.1 modular (Twig server-rendered). Sem Inertia, sem SPA, sem Bootstrap. UI com **Tailwind CSS v4** via AssetMapper + `symfonycasts/tailwind-bundle` (binary standalone, sem Node).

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
- CSS: Tailwind v4 em [`assets/styles/app.css`](assets/styles/app.css) (`@import "tailwindcss"` + `@theme` + `@layer components`). Tokens light/dark via `data-theme` / classe `dark`. Binary pinado em [`config/packages/symfonycasts_tailwind.yaml`](config/packages/symfonycasts_tailwind.yaml).
- Dev: `php bin/console tailwind:build --watch` (workspace Docker). Prod/CI: `php bin/console tailwind:build --minify` (ou `composer assets:build`).
- UI admin via Twig Components (`PageHeader`, `Panel`, `EmptyState`, `DataTable`, `Pagination`) + Live Components nas indexes. Preferir utilitários Tailwind e classes de `@layer components` existentes; skill do projeto: `.cursor/skills/tailwind-twig-admin`.
- Ícones: `symfony/ux-icons` (Heroicons; SVGs em `assets/icons/`).
- Stimulus: `theme`, `confirm`, `toast`, `sidebar`, `dropdown`.
- Feedback ao usuário: `addFlash('success'|'danger'|'warning'|'info')` → toast centro-bottom (nunca alerta inline na página). Erros de campo no form.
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
php bin/console tailwind:build --watch   # CSS em desenvolvimento
composer assets:build                    # tailwind minify
composer lint:check
composer test
composer ci
```

Seed: `admin@example.com` / `password` (papel Administrator com todas as permissões).

Sessão em Redis (`REDIS_URL`). Testes usam `symfony_twig_testing` — nunca o DB de desenvolvimento. O bootstrap preserva o host de `DATABASE_URL` (Docker `postgres` ou CI `127.0.0.1`) e só isola o nome do banco.

## O que não fazer

- Não introduzir Inertia, SPA frontend ou Bootstrap. Live Components (Symfony UX) ok para listas/filtros.
- Não adicionar Node/`package.json` só por causa do CSS — o binary do Tailwind vem do bundle.
- Não colocar entidades de volta em `src/Entity/` genérico (exceto se for Shared explícito).
- Não expor registro público; usuários são criados no admin.
- Não commitar segredos; use `.env` só para defaults e `.env.local` para overrides.

## Flex / pacotes

Prefira `composer require` + recipe Flex. `extra.symfony.allow-contrib` está `true`.
Consulte `composer.json` / `symfony.lock` antes de assumir pacotes.
