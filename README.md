# Symfony Twig Boilerplate

Base para um admin server-rendered em Symfony 8.2 e Twig, pensada para crescer em módulos sem virar um monólito bagunçado. Já vem com login, 2FA, papéis e permissões, auditoria, storage privado, filas, agendamentos, tempo real e Docker de desenvolvimento e produção.

![Painel administrativo do Symfony Twig Boilerplate](docs/screenshot.png)

## Sobre

O projeto é um monólito modular: cada capacidade de negócio mora em um módulo com camadas claras (`Domain`, `Application`, `Infrastructure`, `Presentation`). A interface é Twig com Tailwind CSS v4, tema claro e escuro, e componentes reutilizáveis. A autorização usa permissões no formato `recurso.acao`, não só `ROLE_*`.

Serve como ponto de partida para sistemas administrativos que vão ganhar dezenas de CRUDs. O que já está pronto cobre o que todo admin precisa no dia 1: usuários criados no painel, reset de senha, perfil com avatar, sessão em Redis, healthcheck, CSP, logs configuráveis e páginas de erro no visual do sistema.

## Stack

- PHP 8.4+, Symfony 8.2
- PostgreSQL 18, Redis, Mailpit
- Twig + Asset Mapper + Stimulus + Tailwind CSS v4 (`symfonycasts/tailwind-bundle`, sem Node)
- Doctrine ORM, Messenger, Scheduler, Scheb 2FA

## Subir o ambiente

```bash
cp .env.example .env   # se necessário
docker compose -f compose.dev.yaml up -d --build
docker compose -f compose.dev.yaml exec workspace bash
```

Dentro do `workspace`:

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php bin/console tailwind:build --watch   # em outro terminal, durante o desenvolvimento
```

Aplicação: [http://localhost:8080](http://localhost:8080)  
Mailpit: [http://localhost:8025](http://localhost:8025)

### Credenciais seed

- E-mail: `admin@example.com`
- Senha: `password`

## Comandos úteis

```bash
composer lint          # php-cs-fixer (aplica)
composer lint:check    # php-cs-fixer --dry-run
composer phpstan       # análise estática (nível 6)
composer deptrac       # regras de arquitetura
composer assets:build  # tailwind:build --minify
composer test          # phpunit
composer ci            # assets:build + lint:check + phpstan + deptrac + test

php bin/console app:permissions:sync
php bin/console app:admin:create email@example.com "Nome"
php bin/console debug:scheduler
php bin/console messenger:failed:show
```

Messenger e scheduler rodam como serviços no Compose (`messenger-worker`, `scheduler`). Reinicie-os depois de alterar handlers ou agendamentos.

## Interface

O visual usa paletas neutras para tema claro e escuro, definidas em `assets/styles/tokens.css`. Os componentes ficam em `templates/components/Ui/` e são usados como `<twig:Ui:Form:Input label="Nome" />`. O tema de formulários do Symfony compartilha as mesmas classes. Fontes, ícones e scripts são servidos localmente; só o monitor do Messenger usa CDN.

A página **Template** (`/admin/template`) mostra todos os componentes com o código de uso. Em um banco existente, rode `php bin/console app:permissions:sync` para liberá-la.

Para remover o catálogo em um projeto derivado, apague:

- `src/AdminShell/Presentation/Template/`
- `templates/admin/template/`
- `assets/styles/components/showcase.css` e o `@import` em `assets/styles/app.css`
- `assets/controllers/scrollspy_controller.js` e `realtime_demo_controller.js`
- `tests/Functional/TemplatePageTest.php`
- o link em `templates/partials/sidebar.html.twig`
- as permissões `template.*` em `PermissionName` e `PermissionCatalog`

## Storage

Arquivos ficam no Flysystem (`default.storage`), em disco privado `var/storage`. O perfil permite enviar um avatar JPEG, PNG ou WebP, ajustar o recorte circular e ampliar a foto; a imagem sai por rota autenticada. Detalhes em [`docs/storage.md`](docs/storage.md).

## Logs e auditoria

O Monolog lê `LOG_CHANNEL` (`single`, `daily` ou `stderr`), `LOG_LEVEL` e `LOG_MAX_FILES` (dias no canal `daily`). Em desenvolvimento o padrão é `daily` com 14 arquivos em `var/log`. Em produção o Compose usa `stderr` e JSON, para o coletor do container.

A tabela `audit_logs` é independente desse arquivo. `AUDIT_RETENTION_DAYS=365` apaga registros mais antigos todo dia às 03:15 UTC. Use `0` para guardar para sempre.

As páginas de erro (403, 404, 500 e as demais mais comuns) usam o visual do admin quando a URL é `/admin` e há sessão, e o visual externo nas rotas públicas e de autenticação. Em `dev` com debug ligado o Symfony continua mostrando o stack trace.

## Tempo real

Os dois ambientes sobem um hub Mercure. Os eventos saem por um outbox transacional e chegam ao navegador por SSE. Veja o [guia de tempo real](docs/realtime.md) e o exemplo na página Template.

## Segurança

- Ninguém concede papéis ou permissões que não possui, nem gerencia usuários com mais acesso. O papel `administrator` é protegido e o último administrador ativo não pode ser removido.
- Desativar um usuário encerra as sessões dele na requisição seguinte.
- Trocar senha, trocar e-mail e mexer no 2FA exigem a senha atual. Um novo e-mail só vale depois de confirmado.
- O 2FA gera 10 códigos de recuperação de uso único e recusa códigos TOTP repetidos.
- Pedidos de redefinição de senha e confirmações de senha têm limite em `config/packages/rate_limiter.yaml`.
- `messenger.view` dá leitura no monitor e `messenger.manage` libera as ações.
- Login, falhas de login, logout e alterações de acesso são auditados.
- Em produção, as respostas levam `Content-Security-Policy` com nonce e a aplicação recusa segredos ausentes ou de desenvolvimento.

Em um banco existente, rode `php bin/console doctrine:migrations:migrate` e `php bin/console app:permissions:sync`. A migration cria a extensão `pg_trgm` do Postgres.

## Módulos

| Módulo | Responsabilidade |
|--------|------------------|
| `Identity` | Usuário, login, reset password, perfil, 2FA |
| `AccessControl` | Papéis, permissões, voter, catálogo |
| `Audit` | Log de auditoria e retenção (`AUDIT_RETENTION_DAYS`) |
| `Realtime` | Eventos em tempo real, presença e outbox |
| `AdminShell` | Dashboard, Messenger Monitor e catálogo de componentes |
| `Shared` | Health, home, transações, scheduler, storage e infraestrutura do Messenger |

As convenções de casos de uso, jobs e agendamentos estão em [AGENTS.md](AGENTS.md).

## Redis e filas

Uma única instância Redis, com persistência em disco (AOF) e sem descarte automático (`noeviction`):

| DB | Uso | Variável |
|----|-----|----------|
| 0 | Fila do Messenger | `MESSENGER_TRANSPORT_DSN` |
| 1 | Sessões | `REDIS_SESSION_URL` |
| 2 | Locks, scheduler, rate limit e monitor | `REDIS_STATE_URL` |
| 3 | Cache da aplicação (expira em 1 hora) | `REDIS_CACHE_URL` |

Em produção o cache fica numa instância própria, `redis-cache`, com `allkeys-lru`, para não disputar memória com a fila e as sessões.

Mensagens têm 3 novas tentativas (5s, 10s, 20s) e depois vão para o transporte `failed` no Postgres. Jobs ligados a uma gravação no banco passam antes pelo outbox transacional no Postgres, então não se perdem se o processo cair depois do commit. O scheduler usa um lock no Redis, então um segundo processo fica em espera.

## Healthcheck

- `/health`: banco, Redis e storage. Usado pelo orquestrador.
- `/health/workers`: tamanho da fila (`HEALTH_QUEUE_MAX`), falhas acumuladas (`HEALTH_FAILED_MAX`) e presença de worker e scheduler. Use em monitoramento externo.

Ambos retornam 503 quando algo falha. Os detalhes ficam no log.

## Testes

```bash
# no workspace (usa DB symfony_twig_testing)
DATABASE_URL="${DATABASE_URL/\/symfony_twig\?//symfony_twig_testing?}" php bin/console doctrine:migrations:migrate --env=test --no-interaction
composer test
```

## Deploy de produção

```bash
cp .env.prod.example .env.prod   # preencha os valores
alias dc='docker compose -f compose.prod.yaml --env-file .env.prod'

dc up -d --build
dc exec php-fpm php bin/console app:admin:create voce@example.com "Seu nome"
```

A cada deploy, o serviço `migrate` aplica as migrations, sincroniza permissões e cifra segredos TOTP antigos antes de a aplicação subir. Para atualizar, repita `dc up -d --build`.

- **Proxy HTTPS:** o nginx escuta em `127.0.0.1:8080` por padrão. Coloque um proxy com TLS na frente e defina `SYMFONY_TRUSTED_PROXIES` (`private_ranges` ou o IP do proxy) para que cookies seguros e o limite de login funcionem.
- **Coolify:** crie o recurso como Docker Compose apontando para `/compose.prod.yaml`, defina as variáveis de `.env.prod.example` e aponte o domínio para o serviço `nginx` na porta `8080`.
- **Escala:** `dc up -d --scale messenger-worker=3`. Mantenha um único `scheduler`.
- **`DEFAULT_URI` e `APP_HOST`:** use HTTPS e não termine `DEFAULT_URI` com barra; precisam refletir o endereço público. Os links de e-mail usam `DEFAULT_URI`, e requisições para outro host são recusadas.
- **`TOTP_ENCRYPTION_KEY`:** guarde fora do servidor. Perder a chave invalida o 2FA de todos os usuários.
- **Backups:** faça backup dos volumes `postgres-data`, `redis-data` e `storage-data`.

## Qualidade / CI

O workflow `.github/workflows/ci.yml` roda assets, lint, PHPStan, Deptrac, validação do schema e testes. Um segundo job constrói a imagem de produção e faz um smoke test com `compose.prod.yaml`.
