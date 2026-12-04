<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Controller;

use App\AccessControl\Domain\PermissionName;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Zenstruck\Messenger\Monitor\Controller\MessengerMonitorController as BaseMessengerMonitorController;

#[Route('/admin/messenger')]
#[IsGranted(PermissionName::MessengerView->value)]
final class MessengerMonitorController extends BaseMessengerMonitorController
{
}
