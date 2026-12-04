# Symfony Twig Boilerplate

Monólito modular Symfony 8.1 + Twig com autenticação, RBAC, auditoria, Messenger, Scheduler e 2FA.

## Stack

- PHP 8.4+, Symfony 8.1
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
composer assets:build  # tailwind:build --minify
composer test          # phpunit
composer ci            # assets:build + lint:check + test
```

Messenger / scheduler já rodam como serviços no Compose (`messenger-worker`, `scheduler`).

## Módulos

| Módulo | Responsabilidade |
|--------|------------------|
| `Identity` | Usuário, login, reset password, perfil, 2FA |
| `AccessControl` | Papéis, permissões, voter, catálogo |
| `Audit` | Log de auditoria |
| `AdminShell` | Dashboard e Messenger Monitor |
| `Shared` | Health, home, mensagens, scheduler, ProcessedMessage |

## Testes

```bash
# no workspace (usa DB symfony_twig_testing)
composer test
```

## Qualidade / CI

O workflow `.github/workflows/ci.yml` sobe Postgres + Redis, roda `composer assets:build`, `composer lint:check` e `composer test`.
