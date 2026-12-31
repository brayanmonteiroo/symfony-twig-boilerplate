<?php

declare(strict_types=1);

namespace App\Identity\Application\Dto;

interface EmailInputInterface
{
    public function getEmail(): string;

    public function getUserId(): ?int;
}
