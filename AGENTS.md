# AGENTS.md

Boilerplate Symfony 8.1 modular (Twig server-rendered). Sem Inertia, sem SPA, sem Bootstrap. UI com **Tailwind CSS v4** via AssetMapper + `symfonycasts/tailwind-bundle` (binary standalone, sem Node).

## Filosofia

Este projeto existe para **crescer até dezenas/centenas de funcionalidades** sem virar monólito bagunçado. Prioridades, nesta ordem:

1. **Modularidade** — cada capacidade de negócio mora em um módulo com fronteiras claras.
2. **Manutenção fácil** — mudanças locais; um CRUD novo não espalha arquivos em pastas genéricas.
3. **Arquitetura limpa o bastante** — camadas por módulo; controllers finos; domínio sem HTTP/Twig.
4. **Performance pragmática** — Twig + AssetMapper + queries conscientes; sem SPA “por padrão”.
5. **Segurança por permissão** — slugs (`recurso.acao`), não só `ROLE_*`.

Se uma mudança quebra essas prioridades (Entity genérica, god-controller, CSS/JS acoplado a um módulo errado, feature sem permissão), **não faça**.

## Arquitetura de módulos

```
src/
  Shared/          # transversal: health, home, mensagens, scheduler, Doctrine shared
  Identity/        # User, auth, reset password, perfil, 2FA
  AccessControl/   # Role, Permission, PermissionName, PermissionCatalog, PermissionVoter
  Audit/           # AuditLog + AuditRecorder
  AdminShell/      # Dashboard + MessengerMonitorController (casca do admin)
  Twig/            # Twig Components / Live Components reutilizáveis (UI)
  DataFixtures/    # seeds (fora dos módulos de domínio)
  Kernel.php       # permanece na raiz
```

Cada módulo de domínio segue:

```
Modulo/
  Domain/          # entidades, value objects, enums, interfaces de repositório
  Application/     # casos de uso, serviços de aplicação, catálogos
  Infrastructure/  # Doctrine repos, adapters, integrações
  Presentation/    # Controllers, Form types, Security helpers de UI
```

Nem todo módulo precisa de todas as pastas no dia 1 (`AdminShell` hoje é sobretudo `Presentation/`). Crie a camada quando houver código real — não pastas vazias “por cerimônia”.

### Dependências entre módulos (regra de ouro)

Direção permitida (exemplos):

- `Presentation` → `Application` / `Domain` (do próprio módulo ou contratos estáveis)
- Qualquer módulo → `AccessControl` (só para `PermissionName` / checagens)
- CRUDs → `Audit` (`AuditRecorder`) quando a ação deve ser auditada
- `AdminShell` / UI → módulos via rotas e permissões, sem conhecer detalhes de persistência alheios
- `Shared` → só coisas **realmente** transversais (não “jogar feature nova em Shared”)

Evite:

- Módulo A importar entidades/repositórios internos de B sem necessidade (prefira API de Application ou evento/mensagem)
- `Domain` depender de Symfony HttpFoundation, Twig, Forms ou controllers
- Ciclos Identity ↔ AccessControl além do necessário (User conhece Role; permissões via `PermissionName`)

### Doctrine / serviços

- Mapeamento por módulo em [`config/packages/doctrine.yaml`](config/packages/doctrine.yaml) (`dir` apontando para o `Domain` do módulo).
- Novo módulo com entidades: **adicione um mapping** Doctrine + exclua entidades do `resource` de serviços em [`config/services.yaml`](config/services.yaml) (como Identity/AccessControl/Audit).
- Migrations em `migrations/` — uma evolução de schema versionada; não editar migration já aplicada em ambientes compartilhados.
- **Anti-N+1 (obrigatório em listagens):** se o template/UI acessa associação (ex.: `user.userRoles`, `role.permissions`), o repositório deve fazer `leftJoin` + `addSelect` e paginar com [`QueryPaginator`](src/Shared/Infrastructure/Persistence/QueryPaginator.php) (`fetchJoinCollection: true`). Não use `setMaxResults` direto em query com join to-many.
- Detalhe/edição: preferir `findOneWithRelations()` + `#[MapEntity(expr: 'repository.findOneWithRelations(id)')]` em vez de lazy no Twig.
- Usuário autenticado: `UserRepository` implementa `UserLoaderInterface` e já hidrata roles + permissions (evita N+1 no `PermissionVoter`).

## Como evoluir: novo módulo / feature

Checklist obrigatório ao adicionar uma capacidade (ex.: `Cms`, `Billing`, `Catalog`):

1. **Nome do módulo** em PascalCase sob `src/{Modulo}/` com as camadas necessárias.
2. **Permissões** em [`PermissionName`](src/AccessControl/Domain/PermissionName.php) (`recurso.acao`, inclua `*.sidebar` se entrar no menu) + grupo em [`PermissionCatalog`](src/AccessControl/Application/PermissionCatalog.php) + labels.
3. **Fixtures** — sincronizar permissões no seed ([`AppFixtures`](src/DataFixtures/AppFixtures.php)); papel Administrator deve continuar com o catálogo completo.
4. **Controllers** finos em `Presentation/Controller/Admin/` com `#[Route]` + `#[IsGranted(PermissionName::...->value)]`.
5. **UI** — templates em `templates/admin/{recurso}/`; indexes com Live Component quando houver filtro/paginação; reutilizar Twig Components (`PageHeader`, `Panel`, `DataTable`, …).
6. **Sidebar** — link em [`templates/partials/sidebar.html.twig`](templates/partials/sidebar.html.twig) guardado por `is_granted('….sidebar')`.
7. **Formulários** — Form types no módulo; theme global em `templates/form/theme.html.twig`; feedback global só via `addFlash` → toast.
8. **Auditoria** — `AuditRecorder` em create/update/delete relevantes.
9. **Doctrine mapping + services exclude** se houver entidades novas.
10. **Testes** — pelo menos caminho feliz de acesso/listagem quando a feature for admin; DB de teste `symfony_twig_testing`.
11. **Docs** — atualizar a lista de módulos neste arquivo e o README se a capacidade for “de produto”.

Feature pequena que cabe em módulo existente (ex.: campo novo em User): **não** crie módulo novo; estenda Identity. Módulo novo = bounded context / área de negócio distinta.

## Camadas — o que vai onde

| Camada | Coloque | Não coloque |
|--------|---------|-------------|
| `Domain` | Entity, enum, invariantes, interface de repo | Request/Response, Twig, FormType |
| `Application` | Orquestração, catalogos, policies de app | SQL cru, HTML |
| `Infrastructure` | Repository Doctrine, mailer adapters, APIs externas | Regras de negócio “escondidas” só no repo |
| `Presentation` | Controller, Form, Live/Twig wiring | Persistência direta espalhada sem serviço/repo |

## Convenções

- `declare(strict_types=1);` em todo PHP.
- Controllers finos com `#[Route]` e `#[IsGranted('permission.slug')]` (preferir `PermissionName::X->value`).
- Autorização por **permissões** (slugs), não só `ROLE_*`. O voter é `PermissionVoter`.
- UI em **português (pt_BR)**. Locale padrão: `pt_BR`.
- CSS: Tailwind v4 em [`assets/styles/app.css`](assets/styles/app.css) (`@import "tailwindcss"` + `@theme` + `@layer components`). Tokens light/dark via `data-theme` / classe `dark`. Binary pinado em [`config/packages/symfonycasts_tailwind.yaml`](config/packages/symfonycasts_tailwind.yaml).
- Dev: `php bin/console tailwind:build --watch` (workspace Docker). Prod/CI: `php bin/console tailwind:build --minify` (ou `composer assets:build`).
- UI admin via Twig Components (`PageHeader`, `Breadcrumb`, `Panel`, `EmptyState`, `DataTable`, `Pagination`, `ConfirmDialog`) + Live Components nas indexes. Breadcrumb no header via `{% block page_breadcrumb %}`. Preferir utilitários Tailwind e classes de `@layer components` existentes; skill do projeto: `.cursor/skills/tailwind-twig-admin`.
- Ícones: `symfony/ux-icons` (Heroicons; SVGs em `assets/icons/`).
- Stimulus: `theme`, `confirm`, `toast`, `sidebar`, `dropdown`, `password-visibility`.
- Feedback ao usuário: `addFlash('success'|'danger'|'warning'|'info')` → toast centro-bottom (nunca alerta inline na página). Erros de campo no form.
- Forms Symfony + Twig. Sem Inertia/React/Vue.
- Auditoria via `AuditRecorder` nos CRUDs relevantes.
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
# demo com ~357 usuários (paginação):
php bin/console doctrine:fixtures:load --group=demo --no-interaction
# banco de teste (isolado do dev):
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
php bin/console tailwind:build --watch   # CSS em desenvolvimento
composer assets:build                    # tailwind minify
composer lint:check
composer test
composer ci
```

Seed: `admin@example.com` / `password` (papel Administrator com todas as permissões). Grupo `demo` adiciona `demo.user.001@example.com`… (`password`) via `DemoUsersFixtures`.

Sessão em Redis (`REDIS_URL`), com `cookie_lifetime` / `gc_maxlifetime` explícitos (não depender do default PHP 1440s). Logout é **POST + CSRF** — nunca link GET (Turbo/prefetch deslogava). Testes usam `symfony_twig_testing` — nunca o DB de desenvolvimento. O bootstrap preserva o host de `DATABASE_URL` (Docker `postgres` ou CI `127.0.0.1`) e só isola o nome do banco.

## O que não fazer

- Não introduzir Inertia, SPA frontend ou Bootstrap. Live Components (Symfony UX) ok para listas/filtros.
- Não adicionar Node/`package.json` só por causa do CSS — o binary do Tailwind vem do bundle.
- Não colocar entidades em `src/Entity/` genérico (exceto Shared explícito e justificado).
- Não criar “Utils/Helpers” globais para regra de negócio — coloque no módulo dono.
- Não expor registro público; usuários são criados no admin.
- Não commitar segredos; use `.env` só para defaults e `.env.local` para overrides.
- Não crescer o `AdminShell` com regras de domínio — ele é casca (dashboard/monitor), não dumping ground.

## Flex / pacotes

Prefira `composer require` + recipe Flex. `extra.symfony.allow-contrib` está `true`.
Consulte `composer.json` / `symfony.lock` antes de assumir pacotes.
