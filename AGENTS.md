# AGENTS.md

Boilerplate Symfony 8.2 modular (Twig server-rendered). Sem Inertia, sem SPA, sem Bootstrap. UI com **Tailwind CSS v4** via AssetMapper + `symfonycasts/tailwind-bundle` (binary standalone, sem Node).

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
  Shared/          # transversal: health, home, transações, scheduler, storage, infra do Messenger
  Identity/        # User, auth, reset password, perfil, 2FA
  AccessControl/   # Role, Permission, PermissionName, PermissionCatalog, PermissionVoter
  Audit/           # AuditLog, AuditRecorder e purge por AUDIT_RETENTION_DAYS
  Realtime/        # tempo real com Mercure: outbox, tópicos, presença
  AdminShell/      # Dashboard, MessengerMonitorController e catálogo Template (casca do admin)
  Twig/            # infraestrutura de UI reutilizável (extensões e traits)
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

O Deptrac cobra estas regras no CI. [`deptrac.php`](deptrac.php) define a API pública de cada módulo e de quem ele pode depender; [`deptrac.layers.php`](deptrac.layers.php) define a direção entre camadas. Live Components de um módulo ficam em `Presentation/Live/` e são registrados em `config/packages/twig_component.yaml`.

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
- Novo módulo com entidades: **adicione um mapping** Doctrine. Entidades em `Domain/Entity/` já são excluídas dos serviços em [`config/services.yaml`](config/services.yaml).
- Migrations em `migrations/` — uma evolução de schema versionada; não editar migration já aplicada em ambientes compartilhados.
- **Anti-N+1 (obrigatório em listagens):** se o template/UI acessa associação (ex.: `user.userRoles`, `role.permissions`), o repositório deve fazer `leftJoin` + `addSelect` e paginar com [`QueryPaginator`](src/Shared/Infrastructure/Persistence/QueryPaginator.php) (`QueryPaginator::fromQueryBuilder($qb, User::class, $page, $perPage, fetchJoinCollection: true)`). Buscas usam `QueryPaginator::contains()` com `ESCAPE '!'`. Não use `setMaxResults` direto em query com join to-many.
- Detalhe/edição: preferir `findOneWithRelations()` + `#[MapEntity(expr: 'repository.findOneWithRelations(id)')]` em vez de lazy no Twig.
- Usuário autenticado: `UserRepository` implementa `UserProviderInterface` e hidrata roles + permissions no login e a cada requisição. `refreshUser()` também derruba sessões de contas inativas.

## Como evoluir: novo módulo / feature

Checklist obrigatório ao adicionar uma capacidade (ex.: `Cms`, `Billing`, `Catalog`):

1. **Nome do módulo** em PascalCase sob `src/{Modulo}/` com as camadas necessárias. Registre o módulo em [`deptrac.php`](deptrac.php).
2. **Permissões** em [`PermissionName`](src/AccessControl/Domain/PermissionName.php) (`recurso.acao`, inclua `*.sidebar` se entrar no menu) + grupo em [`PermissionCatalog`](src/AccessControl/Application/PermissionCatalog.php), na mesma ordem da sidebar, + labels.
3. **Sincronização** — `app:permissions:sync` ([`SyncPermissions`](src/AccessControl/Application/UseCase/SyncPermissions.php)) lê o catálogo e mantém o papel Administrator completo. Roda no deploy e nas fixtures; não há passo manual.
4. **Casos de uso e controllers** — escrita em `Application/UseCase/`; controllers finos em `Presentation/Controller/Admin/` com `#[Route]` + `#[IsGranted(PermissionName::...->value)]`.
5. **UI** — templates em `templates/admin/{recurso}/`; indexes com Live Component quando houver filtro/paginação; reutilizar os componentes de `templates/components/Ui/` (catálogo em `/admin/template`).
   Visualização, criação e edição de um CRUD usam o mesmo FormType e o mesmo `form.html.twig`; a visualização passa `'readonly' => true`.
6. **Sidebar** — link em [`templates/partials/sidebar.html.twig`](templates/partials/sidebar.html.twig) guardado por `is_granted('….sidebar')`.
7. **Formulários** — Form types no módulo; theme global em `templates/form/theme.html.twig`; feedback global só via `Toaster`.
8. **Auditoria** — `AuditRecorder` em create/update/delete relevantes.
9. **Doctrine mapping** se houver entidades novas. `src/*/Domain/{Entity,Exception}/` e `src/*/Application/Dto/` já ficam fora dos serviços.
10. **Testes** — pelo menos caminho feliz de acesso/listagem quando a feature for admin, e um teste por handler assíncrono; use [`AppTestCase`](tests/Support/AppTestCase.php). DB de teste `symfony_twig_testing`.
11. **Docs** — atualizar a lista de módulos neste arquivo e o README se a capacidade for “de produto”.

Feature pequena que cabe em módulo existente (ex.: campo novo em User): **não** crie módulo novo; estenda Identity. Módulo novo = bounded context / área de negócio distinta.

## Casos de uso

- Uma classe `final readonly` por ação em `Application/UseCase/`, com `__invoke()`.
- Formulários de escrita usam DTOs em `Application/Dto/`, com as constraints de validação. A entidade só muda dentro do caso de uso.
- Gravação + auditoria dentro de `TransactionRunnerInterface::run()`. Mensagens que não podem se perder usam `#[AsMessage('transactional')]` e são despachadas **dentro** de `run()`; as demais, depois que `run()` retornar.
- Casos de uso dependem de interfaces em `Domain/Repository/`. Listagens e `#[MapEntity]` podem usar o repositório Doctrine.
- Regras violadas viram exceções em `Domain/Exception/` (`\DomainException`), lançadas antes de alterar entidades; o controller converte em flash.
- Casos de uso que mexem em usuários, papéis ou permissões recebem um `Actor` e consultam o `PrivilegeGuard`. `Actor::system()` só em comandos de console.
- Ações sensíveis da própria conta passam por `PasswordConfirmation`.
- Outros módulos acessam dados por serviços de leitura em `Application/` (ex.: `RoleDirectory`, `AuditSummary`).
- Controller: HTTP, formulário, CSRF, flash e redirect.

## Jobs e agendamentos

- Mensagem em `Application/Message/` com `#[AsMessage('async')]`, carregando só IDs e valores simples.
- `#[AsMessage('transactional')]` grava a mensagem no outbox do Postgres na mesma transação, e o worker a encaminha ao Redis.
- Handler em `Application/MessageHandler/` com `#[AsMessageHandler]`. Deve tolerar reexecução e registro inexistente.
- Para evitar duplicatas na fila, despache com `DeduplicateStamp`.
- Agendamentos: implemente `ScheduledTasksProviderInterface` em `Infrastructure/Scheduler/` e use `RecurringMessage::cron()` (UTC). O `ScheduleProvider` central aplica lock e encaminha tudo para `async`.
- Logs da aplicação: `LOG_CHANNEL` (`single` \| `daily` \| `stderr`), `LOG_LEVEL` e `LOG_MAX_FILES`. Auditoria no banco: `AUDIT_RETENTION_DAYS` (`0` desliga o purge). O job do módulo Audit roda às 03:15 UTC.
- E-mails não definem `from`; o remetente vem de `MAILER_FROM`. Links gerados no worker usam `DEFAULT_URI`.
- Testes: transporte `in-memory://?serialize=true`; use `dispatched()` e `consume()` de `AppTestCase`.

## Tempo real

Guia completo em [`docs/realtime.md`](docs/realtime.md).

- Publique com `RealtimePublisherInterface` ou `TurboStreamPublisher`. Só o módulo `Realtime` conhece o Mercure.
- `publish()` pode ser chamado dentro da transação: o outbox entrega depois do commit.
- Cada tópico precisa de um `TopicAuthorizerInterface` em `Infrastructure/Realtime/` do módulo dono. Ações do navegador implementam `RealtimeActionInterface`.
- No Twig, use `data-controller="realtime"` com `data-realtime-topic-value`.
- Mudanças de acesso de um usuário chamam `RealtimeSessions::refresh()`.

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
- CSS: Tailwind v4. [`assets/styles/app.css`](assets/styles/app.css) só importa `tokens.css`, `base.css`, `layout.css` e `components/*.css`. Cores e medidas ficam em `tokens.css` (variáveis `--ui-*`), com tema claro e escuro via `data-theme`. Binary pinado em [`config/packages/symfonycasts_tailwind.yaml`](config/packages/symfonycasts_tailwind.yaml).
- Dev: `php bin/console tailwind:build --watch` (workspace Docker). Prod/CI: `php bin/console tailwind:build --minify` (ou `composer assets:build`).
- UI via Twig Components em `templates/components/Ui/{Action,Form,Feedback,Overlay,Navigation,Layout,Data}/`, usados como `<twig:Ui:Action:Button variant="secondary">`. Props comuns: `variant`, `size`, `disabled`. Ações repetidas usam `CreateButton`, `SaveButton`, `BackButton`, `EditButton`, `FilterButton` e `ClearButton`. Visual sóbrio, sem gradientes. Breadcrumb no header via `{% block page_breadcrumb %}`. Guia: `.cursor/skills/tailwind-twig-admin`.
- Componente novo: crie o template na categoria certa, o estilo em `assets/styles/components/` e um exemplo em `templates/admin/template/`.
- Ícones: `symfony/ux-icons` (Lucide; SVGs em `assets/icons/lucide/`). O traço fica em `--ui-icon-stroke` (`1.5`) para manter o peso visual.
- Stimulus em `assets/controllers/`: `theme`, `sidebar`, `confirm`, `dialog`, `dropdown`, `toast`, `toaster`, `tabs`, `combobox` e outros. Abra modais com `data-dialog-open="id"`.
- Feedback de ações: injete `App\Shared\Presentation\Toast\Toaster` e chame `success()`, `danger()`, `warning()` ou `info()`. Em Live Components use `dispatchBrowserEvent('toast', ['variant' => 'success', 'message' => '...'])`; no JS, `toast()` de `assets/ui/toast.js` ou `data-action="toaster#show"`; em tempo real, `RealtimeEvent::notice()`. `Ui:Feedback:Alert` só para avisos fixos de contexto. Erros de campo no form.
- Forms Symfony + Twig. Sem Inertia/React/Vue.
- Auditoria via `AuditRecorder` nos CRUDs relevantes. A retenção fica em `AUDIT_RETENTION_DAYS`; o purge não grava nova linha de auditoria.
- Páginas de erro em `templates/bundles/TwigBundle/Exception/`: layout admin em `/admin` autenticado, guest nas telas de autenticação, público no restante. 500 usa casca mínima.
- Messenger: transporte Redis `async`, falhas em Doctrine; Monitor Zenstruck em `/admin/messenger` exige `messenger.view` para leitura e `messenger.manage` para ações.
- Redis: instância persistente com `noeviction` (DB 0 fila, DB 1 sessões, DB 2 estado). O cache usa o DB 3 em dev e a instância `redis-cache` em produção. O cache expira em 1 hora por padrão; pools próprios devem definir `default_lifetime`. Estado que não pode sumir com `cache:pool:clear` usa um pool filho de `cache.state`.
- Códigos de recuperação do 2FA ficam em hash (`RecoveryCodes`). Segredo TOTP fica cifrado em `User`; só o `DecryptingTotpAuthenticator` e `TotpSecretCipherInterface` lidam com o valor em claro.
- Rotas novas exigem login por padrão. Rotas públicas precisam de entrada em `access_control`. IDs em rotas usam `\d{1,9}`.
- CSP ativa fora de dev: nada de `style=""`, `onclick` ou `<script>` sem `nonce="{{ csp_nonce() }}"`.
- Segredos de desenvolvimento ficam em `.env.dev` e `.env.test`; não os declare em `.env`.
- Health: `/health` (banco, Redis e storage) e `/health/workers` (fila, falhas, worker e scheduler). Novas checagens implementam `HealthCheckInterface`.
- Arquivos: injete `League\Flysystem\FilesystemOperator` com `#[Target('default.storage')]`. Grave só em storage privado (`var/storage`), nunca em `public/`. Paths relativos gerados pela aplicação; valide com `SafeStoragePath`. Guia: [`docs/storage.md`](docs/storage.md).

## Docker

```bash
docker compose -f compose.dev.yaml up -d --build
docker compose -f compose.dev.yaml exec workspace bash
```

Serviços: `nginx`, `php-fpm`, `workspace`, `postgres`, `redis`, `mercure`, `messenger-worker`, `scheduler`, `mailpit`. Depois de alterar `.env`, rode `docker compose -f compose.dev.yaml up -d`. Depois de alterar handlers, `docker compose -f compose.dev.yaml restart messenger-worker scheduler`.

Produção: [`compose.prod.yaml`](compose.prod.yaml) e `docker/production/`. Variável de ambiente nova e obrigatória deve entrar em `.env`, `.env.example`, `compose.prod.yaml` e `.env.prod.example`.

## Comandos

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
# demo com ~357 usuários (paginação):
php bin/console doctrine:fixtures:load --group=demo --no-interaction
# banco de teste (isolado do dev), dentro do workspace:
DATABASE_URL="${DATABASE_URL/\/symfony_twig\?//symfony_twig_testing?}" php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/console tailwind:build --watch   # CSS em desenvolvimento
composer assets:build                    # tailwind minify
composer lint:check
composer phpstan                         # nível 6, sem baseline
composer deptrac                         # fronteiras entre módulos e camadas
composer test
composer ci
```

Seed: `admin@example.com` / `password` (papel Administrator com todas as permissões). Grupo `demo` adiciona `demo.user.001@example.com`… (`password`) via `DemoUsersFixtures`.

Sessão em Redis (`REDIS_SESSION_URL`), com `cookie_lifetime` / `gc_maxlifetime` explícitos (não depender do default PHP 1440s). Logout é **POST + CSRF** — nunca link GET (Turbo/prefetch deslogava). Testes usam `symfony_twig_testing` — nunca o DB de desenvolvimento. O bootstrap preserva o host de `DATABASE_URL` (Docker `postgres` ou CI `127.0.0.1`) e só isola o nome do banco.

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
