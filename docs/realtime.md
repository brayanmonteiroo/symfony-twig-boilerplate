# Tempo real com Mercure

O servidor envia eventos ao navegador por SSE através de um hub Mercure. Ações do navegador vão por HTTP comum. O módulo `src/Realtime/` esconde o Mercure do restante da aplicação.

## Como funciona

1. Um caso de uso chama `RealtimePublisherInterface::publish()` dentro de uma transação. O evento é gravado em `realtime_outbox`.
2. Na mesma transação, `DeliverRealtimeEventMessage` entra no outbox do Messenger. Depois do commit, o worker entrega ao hub.
3. A cada minuto, `RelayRealtimeOutboxMessage` reenvia pendências e apaga eventos com mais de um dia.
4. O navegador pede autorização em `POST /realtime/authorize`, recebe um cookie `HttpOnly` válido por 5 minutos e abre uma única conexão por aba.

A entrega é pelo menos uma vez. O cliente descarta duplicatas pelo `id` e retoma do último evento recebido ao reconectar.

## Liberar um tópico

Tópicos têm o formato `recurso/id`. Todo tópico é negado até que um módulo o autorize.

```php
// src/Sales/Infrastructure/Realtime/OrderTopicAuthorizer.php
final readonly class OrderTopicAuthorizer implements TopicAuthorizerInterface
{
    public function pattern(): string
    {
        return 'orders/{id}';
    }

    public function allows(Subscriber $subscriber, array $params): bool
    {
        return $subscriber->can('orders.show');
    }

    public function hasPresence(): bool
    {
        return false;
    }
}
```

## Publicar

```php
$this->transaction->run(function () use ($order): void {
    $this->orders->save($order);
    $this->realtime->publish(new Topic('orders/'.$order->getId()), new RealtimeEvent('sales.order_paid', ['total' => 100]));
});
```

- `publishEphemeral()` entrega na hora, sem garantia. Use para sinais como "digitando".
- `TurboStreamPublisher::publish($topic, 'prepend', 'alvo', 'sales/_item.html.twig', [...])` atualiza um trecho da página.
- `RealtimeEvent::notice($type, $mensagem, 'success')` publicado em `users/{id}` aparece como toast em qualquer página.
- `RealtimeSessions::refresh($userId)` força o navegador a pedir nova autorização.

Envie apenas o necessário. Quem assina o tópico vê o conteúdo inteiro, inclusive os nomes dos outros tópicos do mesmo evento.

## Receber no navegador

```html
<div data-controller="realtime order" data-realtime-topic-value="orders/10"
     data-realtime-presence-value="true"
     data-action="realtime:message->order#update realtime:presence->order#members">
</div>
```

Em JavaScript, importe `realtime` de `assets/realtime/client.js` e use `subscribe()`, `watchPresence()` e `send()`.

## Ações do navegador

Implemente `RealtimeActionInterface` e chame `realtime.send('sales.typing', { orderId: 10 })`. A rota `POST /realtime/actions/{nome}` já exige login, CSRF e respeita o limite de requisições. A autorização e a validação ficam no `handle()`.

## Segurança

- Todos os eventos são privados e o hub não aceita conexões anônimas.
- O nginx só repassa assinaturas. A publicação acontece pela rede interna, com chave própria.
- O hub encerra cada conexão após 5 minutos, então um acesso revogado dura no máximo esse tempo.
- O cookie é compartilhado entre abas. Ao reconectar, o cliente pede nova autorização.

## Operação

```bash
php bin/console app:realtime:publish users/1 debug.ping '{"notice":"Olá"}'
curl localhost:8080/health/workers
```

- A integração é ligada por `REALTIME_ENABLED=1` nos arquivos compose. Em produção, `REALTIME_ENABLED_OVERRIDE=0` desliga.
- O hub é configurado em `docker/development/mercure/Caddyfile` e `docker/production/mercure/Caddyfile`.
- Em produção, `DEFAULT_URI` deve usar HTTPS e o proxy reverso não pode acumular respostas SSE em buffer.
- Se mudar `DEFAULT_URI`, ajuste também `MERCURE_PUBLIC_URL`. O cookie de assinatura vale para o host aberto no navegador, então `localhost` e `127.0.0.1` funcionam.
- O `php-fpm` e o worker esperam o Mercure ficar saudável antes de subir.
- Em HTTP/1.1 o navegador limita a cerca de 6 conexões por origem, e cada aba usa uma.
- O Mercure de código aberto roda em um único nó.

## Testes

`RecordingHub` guarda os eventos entregues. Use `consume()` de `AppTestCase` para processar o outbox. `MercureHubTest` roda contra o hub real.
