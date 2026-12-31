<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\AppTestCase;

final class TemplatePageTest extends AppTestCase
{
    public function testCatalogRendersForAdministrator(): void
    {
        $this->client->loginUser($this->admin());
        $crawler = $this->client->request('GET', '/admin/template');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('aside a[href="/admin/template"][aria-current="page"]');
        self::assertCount(8, $crawler->filter('.showcase__section'));
        self::assertCount(\count($crawler->filter('.example')), $crawler->filter('.example__code code'));
    }

    public function testDemoFormUsesGlobalTheme(): void
    {
        $this->client->loginUser($this->admin());

        $this->submit('/admin/template', 'Salvar projeto', []);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('#template_demo_form_name[aria-invalid="true"]');
        self::assertSelectorTextContains('#template_demo_form_name_error1', 'Informe o nome do projeto.');

        $this->submit('/admin/template', 'Salvar projeto', ['template_demo_form[name]' => 'Demo']);
        self::assertResponseRedirects('/admin/template#exemplos');
    }

    public function testCatalogRequiresPermission(): void
    {
        $this->client->loginUser($this->createUser());
        $this->client->request('GET', '/admin/template');
        self::assertResponseStatusCodeSame(403);
    }
}
