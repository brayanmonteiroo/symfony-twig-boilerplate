<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Toast;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;

/**
 * Enfileira toasts exibidos na próxima página renderizada.
 */
final readonly class Toaster
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    public function success(string $message): void
    {
        $this->show(ToastType::Success, $message);
    }

    public function danger(string $message): void
    {
        $this->show(ToastType::Danger, $message);
    }

    public function warning(string $message): void
    {
        $this->show(ToastType::Warning, $message);
    }

    public function info(string $message): void
    {
        $this->show(ToastType::Info, $message);
    }

    public function show(ToastType $type, string $message): void
    {
        $session = $this->requestStack->getSession();
        if (!$session instanceof FlashBagAwareSessionInterface) {
            throw new \LogicException('A sessão não suporta mensagens flash.');
        }
        $session->getFlashBag()->add($type->value, $message);
    }
}
