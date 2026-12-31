<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Application\EmailVerifier;
use App\Identity\Application\PasswordReset;
use App\Identity\Application\TotpSecretCipherInterface;
use App\Tests\Support\AppTestCase;
use OTPHP\Factory;
use OTPHP\TOTPInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountTest extends AppTestCase
{
    public function testProfileAndPasswordUpdate(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->submit('/admin/profile', 'Salvar', ['profile_form[name]' => 'Nome novo']);
        self::assertResponseRedirects('/admin/profile');
        self::assertSame('Nome novo', $this->reloadUser($user)->getName());

        $this->submit('/admin/profile/password', 'Atualizar senha', $this->passwords('nova-senha-123') + ['change_password_form[currentPassword]' => 'password']);
        self::assertResponseRedirects('/admin/profile/password');
        self::assertTrue($this->service(UserPasswordHasherInterface::class)->isPasswordValid($this->reloadUser($user), 'nova-senha-123'));
    }

    public function testPasswordResetFlow(): void
    {
        $user = $this->createUser();
        $this->service(PasswordReset::class)->request($user->getEmail());
        $link = $this->linkFromQueuedEmail();

        $this->client->request('GET', $link);
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Salvar senha')->form($this->passwords('resetada-123')));
        self::assertResponseRedirects('/login');
        self::assertTrue($this->service(UserPasswordHasherInterface::class)->isPasswordValid($this->reloadUser($user), 'resetada-123'));

        $this->client->request('GET', $link);
        $this->client->followRedirect();
        self::assertResponseRedirects('/reset-password');
    }

    public function testEmailConfirmation(): void
    {
        $user = $this->createUser();
        $this->service(EmailVerifier::class)->queueVerification($user);
        $link = $this->linkFromQueuedEmail();

        $this->client->request('GET', preg_replace('/expires=\d+/', 'expires=9999999999', $link) ?? '');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('#toasts [data-variant="danger"]', 'Este link é inválido.');
        self::assertFalse($this->reloadUser($user)->isVerified());

        $this->client->request('GET', $link);
        self::assertResponseRedirects('/login');
        self::assertTrue($this->reloadUser($user)->isVerified());
    }

    public function testTwoFactorLifecycleWithEncryptedSecret(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/admin/profile/2fa');
        $totp = Factory::loadFromProvisioningUri($crawler->filter('code')->text(), new NativeClock());
        self::assertInstanceOf(TOTPInterface::class, $totp);

        $stored = (string) $this->reloadUser($user)->getTotpSecret();
        self::assertStringStartsWith('enc:v1:', $stored);
        self::assertStringNotContainsString($totp->getSecret(), $stored);
        self::assertSame($totp->getSecret(), $this->service(TotpSecretCipherInterface::class)->decrypt($stored));

        $this->submit('/admin/profile/2fa', 'Ativar 2FA', ['totp_enable_form[code]' => '000000' === $totp->now() ? '111111' : '000000']);
        self::assertFalse($this->reloadUser($user)->isTotpEnabled());

        $code = $totp->now();
        $this->submit('/admin/profile/2fa', 'Ativar 2FA', ['totp_enable_form[code]' => $code]);
        self::assertResponseRedirects('/admin/profile/2fa/codes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Códigos de recuperação');
        $this->client->request('GET', '/admin/profile/2fa/codes');
        self::assertResponseRedirects('/admin/profile/2fa');
        self::assertTrue($this->reloadUser($user)->isTotpEnabled());

        $this->client->getCookieJar()->clear();
        $this->submit('/login', 'Entrar', ['email' => $user->getEmail(), 'password' => 'password']);
        self::assertResponseRedirects();
        $crawler = $this->client->followRedirect();
        if ($this->client->getResponse()->isRedirection()) {
            $crawler = $this->client->followRedirect();
        }
        $this->client->submit($crawler->selectButton('Validar')->form(['_auth_code' => $code]));
        self::assertResponseRedirects();
        $this->client->request('GET', '/admin/profile/2fa');
        self::assertResponseIsSuccessful();

        $this->submit('/admin/profile/2fa', 'Desativar 2FA', ['disable[currentPassword]' => 'password']);
        $user = $this->reloadUser($user);
        self::assertFalse($user->isTotpEnabled());
        self::assertNull($user->getTotpSecret());
    }

    /**
     * @return array<string, string>
     */
    private function passwords(string $password): array
    {
        return ['change_password_form[plainPassword][first]' => $password, 'change_password_form[plainPassword][second]' => $password];
    }
}
