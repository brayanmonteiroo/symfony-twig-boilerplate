<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Application\AvatarPath;
use App\Tests\Support\AppTestCase;
use League\Flysystem\FilesystemOperator;

final class ProfileAvatarTest extends AppTestCase
{
    public function testAvatarRequiresAuthentication(): void
    {
        $this->client->request('GET', '/admin/profile/avatar');

        self::assertResponseRedirects();
        $location = $this->client->getResponse()->headers->get('Location');
        self::assertNotNull($location);
        self::assertStringContainsString('/login', $location);
    }

    public function testUploadReplaceRemoveAndSafeDownload(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->uploadAvatar($this->pngFile('foto.png'));
        self::assertResponseRedirects('/admin/profile');

        $user = $this->reloadUser($user);
        $firstPath = $user->getAvatarPath();
        self::assertNotNull($firstPath);
        self::assertTrue(AvatarPath::isOwnedBy($firstPath, (int) $user->getId()));
        self::assertTrue($this->storage()->fileExists($firstPath));

        $this->client->request('GET', '/admin/profile');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('img[src*="/admin/profile/avatar"]');
        self::assertSelectorExists('[data-dialog-open="avatar-preview"]');
        self::assertSelectorExists('#avatar-crop');
        self::assertSelectorExists('[data-controller="avatar-crop"]');

        $bytes = $this->avatarBytes();
        self::assertNotSame('', $bytes);
        self::assertSame('image/png', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertSame('nosniff', $this->client->getResponse()->headers->get('X-Content-Type-Options'));
        self::assertSame('inline', $this->client->getResponse()->headers->get('Content-Disposition'));
        self::assertStringNotContainsString('foto.png', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        self::assertStringContainsString('private', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        $this->client->request('GET', '/admin/profile');
        self::assertSelectorExists('img[src*="/admin/profile/avatar"]');

        $this->uploadAvatar($this->pngFile('outra.png', true));
        self::assertResponseRedirects('/admin/profile');
        $user = $this->reloadUser($user);
        $secondPath = $user->getAvatarPath();
        self::assertNotNull($secondPath);
        self::assertNotSame($firstPath, $secondPath);
        self::assertFalse($this->storage()->fileExists($firstPath));
        self::assertTrue($this->storage()->fileExists($secondPath));

        $this->submit('/admin/profile', 'Salvar', ['profile_form[removeAvatar]' => true]);
        self::assertResponseRedirects('/admin/profile');
        $user = $this->reloadUser($user);
        self::assertNull($user->getAvatarPath());
        self::assertFalse($this->storage()->fileExists($secondPath));

        $this->client->request('GET', '/admin/profile/avatar');
        self::assertResponseStatusCodeSame(404);
    }

    public function testInvalidUploadsAreRejectedAndKeepPreviousAvatar(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);
        $this->uploadAvatar($this->pngFile('ok.png'));
        self::assertResponseRedirects('/admin/profile');
        $kept = $this->reloadUser($user)->getAvatarPath();
        self::assertNotNull($kept);

        foreach ([
            $this->tempFile('svg.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            $this->tempFile('page.html', '<html><body>oi</body></html>'),
            $this->tempFile('foto.php.jpg', '<?php echo "nao";'),
            $this->tempFile('falso.png', 'isto nao e uma imagem'),
        ] as $path) {
            $this->uploadAvatar($path);
            self::assertResponseStatusCodeSame(422);
            $user = $this->reloadUser($user);
            self::assertSame($kept, $user->getAvatarPath());
            self::assertTrue($this->storage()->fileExists($kept));
        }
    }

    public function testTamperedAvatarPathReturnsNotFoundWithoutLeakingStorage(): void
    {
        $user = $this->createUser();
        $user->setAvatarPath('../etc/passwd');
        $this->em()->flush();
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/profile/avatar?v=cache-buster');
        self::assertResponseStatusCodeSame(404);
        self::assertNotSame('image/png', $this->client->getResponse()->headers->get('Content-Type'));

        $user = $this->reloadUser($user);
        $user->setAvatarPath('/var/storage/default/avatars/1/aabbccddeeff00112233445566778899.jpg');
        $this->em()->flush();
        $this->client->loginUser($this->reloadUser($user));
        $this->client->request('GET', '/admin/profile/avatar');
        self::assertResponseStatusCodeSame(404);
        self::assertNotSame('image/jpeg', $this->client->getResponse()->headers->get('Content-Type'));
    }

    private function uploadAvatar(string $path): void
    {
        $crawler = $this->client->request('GET', '/admin/profile');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Salvar')->form();
        $field = $form['profile_form[avatar]'];
        self::assertInstanceOf(\Symfony\Component\DomCrawler\Field\FileFormField::class, $field);
        $field->upload($path);
        $this->client->submit($form);
    }

    private function avatarBytes(): string
    {
        $this->client->request('GET', '/admin/profile/avatar');
        self::assertResponseIsSuccessful();

        return (string) $this->client->getResponse()->getContent();
    }

    private function storage(): FilesystemOperator
    {
        $storage = static::getContainer()->get('default.storage');
        self::assertInstanceOf(FilesystemOperator::class, $storage);

        return $storage;
    }

    private function pngFile(string $name, bool $alternate = false): string
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true);
        self::assertNotFalse($png);
        if ($alternate) {
            $png .= '';
        }

        return $this->tempFile($name, $png);
    }

    private function tempFile(string $name, string $contents): string
    {
        $path = sys_get_temp_dir().'/'.$this->unique('avatar').'-'.$name;
        file_put_contents($path, $contents);

        return $path;
    }
}
