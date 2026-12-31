<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Domain\Entity\User;
use App\Identity\Presentation\Live\UsersTable;
use App\Tests\Support\AppTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class PaginationTest extends AppTestCase
{
    use InteractsWithLiveComponents;

    public function testNumberedPaginationNavigatesAndClamps(): void
    {
        $admin = $this->admin();
        for ($i = 0; $i < 16; ++$i) {
            $name = $this->unique('page');
            $this->em()->persist((new User())->setEmail($name.'@example.com')->setName($name)->setPassword('x'));
        }
        $this->em()->flush();

        $table = $this->createLiveComponent(UsersTable::class, client: $this->client)->actingAs($admin);
        $html = (string) $table->render();
        self::assertStringContainsString('data-live-page-param="2"', $html);
        self::assertStringNotContainsString('&lt;svg', $html);

        $table->call('goToPage', ['page' => 2]);
        self::assertStringContainsString('aria-current="page">2<', (string) $table->render());

        $table->call('goToPage', ['page' => 100000]);
        $component = $table->component();
        self::assertInstanceOf(UsersTable::class, $component);
        self::assertSame($component->getResult()->totalPages(), $component->page);
    }
}
