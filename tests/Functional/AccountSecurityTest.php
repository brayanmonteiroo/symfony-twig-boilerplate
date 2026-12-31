<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Application\Message\RequestPasswordResetMessage;
use App\Identity\Application\PasswordConfirmation;
use App\Identity\Application\RecoveryCodes;
use App\Identity\Application\TotpSecretCipherInterface;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidCurrentPassword;
use App\Tests\Support\AppTestCase;
use Doctrine\DBAL\Connection;
use OTPHP\TOTP;
use Symfony\Component\Clock\NativeClock;

final class AccountSecurityTest extends AppTestCase
{
    public function testDeactivatedUserLosesSession(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/profile');
        self::assertResponseIsSuccessful();

        $this->service(Connection::class)->executeStatement('UPDATE users SET is_active = FALSE WHERE id = ?', [$user->getId()]);
        $this->em()->clear();

        $this->client->request('GET', '/admin/profile');
        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testInactiveStatusIsHiddenWithoutCorrectPassword(): void
    {
        $user = $this->createUser()->setIsActive(false);
        $this->em()->flush();

        $this->login($user->getEmail(), 'errada');
        $this->client->followRedirect();
        self::assertSelectorTextNotContains('body', 'desativada');

        $this->login($user->getEmail(), 'password');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'desativada');
    }

    public function testSessionStoresMinimalUserData(): void
    {
        $user = $this->createUser()->setTotpSecret('enc:v1:abc');
        $data = $user->__serialize();
        self::assertSame(['id', 'email', 'password'], array_keys($data));
        self::assertNotSame($user->getPassword(), $data['password']);
    }

    public function testPasswordChangeRequiresCurrentPassword(): void
    {
        $user = $this->createUser();
        $hash = $user->getPassword();
        $this->client->loginUser($user);

        $this->submit('/admin/profile/password', 'Atualizar senha', [
            'change_password_form[currentPassword]' => 'errada',
            'change_password_form[plainPassword][first]' => 'nova-senha-123',
            'change_password_form[plainPassword][second]' => 'nova-senha-123',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field__error', 'Senha atual incorreta.');
        self::assertSame($hash, $this->reloadUser($user)->getPassword());
    }

    public function testPasswordConfirmationIsRateLimited(): void
    {
        $user = $this->createUser();
        $confirmation = $this->service(PasswordConfirmation::class);
        for ($i = 0; $i < 5; ++$i) {
            try {
                $confirmation->confirm($user, 'errada');
            } catch (InvalidCurrentPassword) {
            }
        }

        $this->expectExceptionMessage('Muitas tentativas');
        $confirmation->confirm($user, 'password');
    }

    public function testEmailChangeNeedsConfirmation(): void
    {
        $user = $this->createUser();
        $old = $user->getEmail();
        $new = $this->unique().'@example.com';
        $this->client->loginUser($user);

        $this->submit('/admin/profile', 'Salvar', ['profile_form[email]' => $new]);
        self::assertResponseStatusCodeSame(422);

        $this->submit('/admin/profile', 'Salvar', ['profile_form[email]' => $new, 'profile_form[currentPassword]' => 'password']);
        self::assertResponseRedirects('/admin/profile');
        self::assertSame($new, $this->reloadUser($user)->getPendingEmail());

        $link = $this->linkFromQueuedEmail();
        self::assertEmailAddressContains(self::getMailerMessage() ?? self::fail(), 'To', $new);

        $this->client->request('GET', str_replace('/verify/email/change', '/verify/email', $link));
        self::assertFalse($this->reloadUser($user)->isVerified());

        $this->client->request('GET', $link);
        self::assertResponseRedirects('/admin/profile');
        $changed = $this->findUser($new);
        self::assertNotNull($changed);
        self::assertNull($changed->getPendingEmail());
        self::assertTrue($changed->isVerified());

        $this->consume();
        $messages = self::getMailerMessages();
        self::assertEmailAddressContains(end($messages) ?: self::fail(), 'To', $old);
    }

    public function testPendingEmailChangeCanBeCancelled(): void
    {
        $user = $this->createUser()->setPendingEmail($this->unique().'@example.com');
        $this->em()->flush();
        $this->client->loginUser($user);

        $this->submitDelete('/admin/profile', '/admin/profile/email/cancel');
        self::assertNull($this->reloadUser($user)->getPendingEmail());
    }

    public function testRecoveryCodesWorkOnceAndCanBeRegenerated(): void
    {
        $user = $this->userWithTotp();
        $codes = $this->service(RecoveryCodes::class)->generate($user);
        $this->em()->flush();
        self::assertCount(10, $codes);
        self::assertNotContains($codes[0], $user->getRecoveryCodes());

        $this->loginWithSecondFactor($user, $codes[0]);
        $this->client->request('GET', '/admin/profile/2fa');
        self::assertResponseIsSuccessful();
        self::assertCount(9, $this->reloadUser($user)->getRecoveryCodes());
        self::assertSame($user->getEmail(), $this->lastAudit('recovery_code')->getActorEmail());

        $this->submit('/admin/profile/2fa', 'Desativar 2FA', ['disable[currentPassword]' => 'errada']);
        self::assertTrue($this->reloadUser($user)->isTotpEnabled());

        $this->submit('/admin/profile/2fa', 'Gerar novos códigos', ['regenerate[currentPassword]' => 'password']);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        self::assertCount(10, $this->reloadUser($user)->getRecoveryCodes());

        $this->client->getCookieJar()->clear();
        $this->loginWithSecondFactor($user, $codes[1]);
        $this->client->request('GET', '/admin/profile');
        self::assertResponseRedirects();
    }

    public function testTotpCodeCannotBeReused(): void
    {
        $user = $this->userWithTotp();
        $code = TOTP::createFromSecret('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', new NativeClock())->now();

        $this->loginWithSecondFactor($user, $code);
        $this->client->request('GET', '/admin/profile');
        self::assertResponseIsSuccessful();

        $this->client->getCookieJar()->clear();
        $this->loginWithSecondFactor($user, $code);
        $this->client->request('GET', '/admin/profile');
        self::assertResponseRedirects();
        self::assertSame('2fa', ($this->lastAudit('login_failed')->getPayload() ?? [])['step']);
    }

    public function testPasswordResetIsRateLimited(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->submit('/reset-password', 'Enviar link', ['reset_password_request_form[email]' => "x$i@example.com"]);
            self::assertCount(1, $this->dispatched(RequestPasswordResetMessage::class));
        }

        $this->submit('/reset-password', 'Enviar link', ['reset_password_request_form[email]' => 'x6@example.com']);
        self::assertResponseRedirects('/reset-password');
        self::assertCount(0, $this->dispatched(RequestPasswordResetMessage::class));
    }

    public function testAuthenticationIsAudited(): void
    {
        $user = $this->createUser();

        $this->login('ninguem@example.com', 'errada');
        self::assertNull($this->lastAudit('login_failed')->getActorEmail());

        $this->login($user->getEmail(), 'errada');
        self::assertSame($user->getEmail(), $this->lastAudit('login_failed')->getActorEmail());

        $this->login($user->getEmail(), 'password');
        self::assertSame($user->getEmail(), $this->lastAudit('login')->getActorEmail());

        $crawler = $this->client->request('GET', '/admin/profile');
        $this->client->submit($crawler->filter('form[action="/logout"]')->form());
        self::assertSame($user->getEmail(), $this->lastAudit('logout')->getActorEmail());
    }

    private function userWithTotp(): User
    {
        $user = $this->createUser()
            ->setTotpSecret($this->service(TotpSecretCipherInterface::class)->encrypt('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'))
            ->setIsTotpEnabled(true);
        $this->em()->flush();

        return $user;
    }

    private function login(string $email, string $password): void
    {
        $this->submit('/login', 'Entrar', ['email' => $email, 'password' => $password]);
    }

    private function loginWithSecondFactor(User $user, string $code): void
    {
        $this->login($user->getEmail(), 'password');
        $crawler = $this->client->request('GET', '/2fa');
        $this->client->submit($crawler->selectButton('Validar')->form(['_auth_code' => $code]));
    }
}
