<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Toast;

enum ToastType: string
{
    case Success = 'success';
    case Danger = 'danger';
    case Warning = 'warning';
    case Info = 'info';
}
