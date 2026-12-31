# Storage de arquivos

A aplicação grava arquivos com [Flysystem](https://github.com/thephpleague/flysystem-bundle), o padrão em projetos Symfony. Cada storage tem um nome e um adapter. O código injeta `League\Flysystem\FilesystemOperator`; o YAML decide se o backend é disco local, memória (teste) ou, no futuro, S3.

Não há facade. Não grave upload em `public/`.

## Storage padrão

[`config/packages/flysystem.yaml`](../config/packages/flysystem.yaml) define `default.storage`:

- adapter local em `var/storage/default`
- visibilidade privada (`0600` / `0700`)
- `skip_links: true` para não seguir symlink

Em teste, [`config/packages/test/flysystem.yaml`](../config/packages/test/flysystem.yaml) troca o mesmo nome para o adapter `memory`.

```php
use League\Flysystem\FilesystemOperator;
use Symfony\Component\DependencyInjection\Attribute\Target;

public function __construct(
    #[Target('default.storage')] private FilesystemOperator $storage,
) {
}

$this->storage->write('relatorios/'.$id.'.pdf', $conteudo);
```

Caminhos são sempre relativos e gerados pela aplicação. Use [`SafeStoragePath`](../src/Shared/Application/SafeStoragePath.php) antes de ler ou apagar um path que veio do banco. Nome original, extensão e `Content-Type` enviados pelo cliente não entram no path.

## Produção

`var/storage` fica fora do docroot. O nginx **não** monta esse diretório. Em [`compose.prod.yaml`](../compose.prod.yaml) o volume `storage-data` é compartilhado só entre `php-fpm`, `messenger-worker` e `scheduler`. Sem o volume, cada container vê um disco diferente.

Inclua `storage-data` no backup, junto de `postgres-data` e `redis-data`.

`GET /health` inclui a checagem `storage`. O JSON público só mostra `ok` ou `error`.

## Avatar no perfil

O perfil (`/admin/profile`) é o exemplo de ponta a ponta:

1. O usuário envia JPEG, PNG ou WebP. No navegador, ajusta o recorte circular (arrastar e zoom) antes de gravar. SVG, HTML e arquivo disfarçado são recusados. O servidor aceita até 2 MB e 4096 px.
2. O conteúdo é lido de novo no servidor (`finfo` + `getimagesize`).
3. O objeto vai para `avatars/{id}/{32 hex}.{ext}` em `default.storage`.
4. A coluna `users.avatar_path` guarda só esse caminho relativo.
5. A foto sai por `GET /admin/profile/avatar`, autenticada, só do próprio usuário. A rota não aceita path nem id de arquivo. O corpo tem no máximo 2 MB.

Download usa `Content-Type` da allow-list, `X-Content-Type-Options: nosniff` e `Cache-Control: private, no-store`. Path adulterado no banco vira 404, sem abrir o disco.

## Outro storage

Quando um módulo precisar de outro conjunto de arquivos, acrescente um storage com o nome da intenção (`invoices.storage`, `users.storage`) e injete com `#[Target('invoices.storage')]`.

## Trocar para S3

1. `composer require league/flysystem-async-aws-s3` (ou `league/flysystem-aws-s3-v3`).
2. Troque o adapter de `default.storage` no YAML e aponte as credenciais para variáveis de ambiente.
3. Mantenha o mesmo nome `default.storage` para não alterar os casos de uso.

A API de leitura e escrita permanece `FilesystemOperator`.
