<?php

namespace App\Security;

use App\Entity\User;
use App\Service\DemoMailboxAccess;
use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\DefaultTwoFactorFormRenderer;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorFormRendererInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

#[AutoconfigureTag('scheb_two_factor.provider', ['alias' => 'demo_mail'])]
final class DemoMailTwoFactor implements TwoFactorProviderInterface
{
    private const SESSION_KEY = 'demo_two_factor_code';

    public function __construct(
        private RequestStack $requests,
        private DemoMailboxAccess $mailbox,
        private Environment $twig,
    ) {
    }

    public function beginAuthentication(AuthenticationContextInterface $context): bool
    {
        $user = $context->getUser();

        return $user instanceof User && $user->isTwoFactorEnabled();
    }

    public function needsPreparation(): bool
    {
        return true;
    }

    public function prepareAuthentication(object $user): void
    {
        $request = $this->requests->getCurrentRequest();
        if (!$user instanceof User || !$request || !$this->mailbox->available($request)) {
            return;
        }

        $request->getSession()->set(self::SESSION_KEY, [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'version' => $user->getTrustedTokenVersion(),
            'code' => sprintf('%06d', random_int(0, 999999)),
            'expires' => time() + 300,
        ]);
    }

    public function validateAuthenticationCode(object $user, #[\SensitiveParameter] string $authenticationCode): bool
    {
        $request = $this->requests->getCurrentRequest();
        if (!$user instanceof User || !$request || !$this->mailbox->available($request)) {
            return false;
        }

        $code = $request->getSession()->get(self::SESSION_KEY);
        if (!$code || $code['id'] !== $user->getId() || $code['version'] !== $user->getTrustedTokenVersion()
            || $code['expires'] <= time() || !hash_equals($code['code'], $authenticationCode)) {
            return false;
        }

        $request->getSession()->remove(self::SESSION_KEY);

        return true;
    }

    public function getFormRenderer(): TwoFactorFormRendererInterface
    {
        $request = $this->requests->getCurrentRequest();

        return new DefaultTwoFactorFormRenderer($this->twig, 'security/two_factor.html.twig', [
            'mailbox_available' => $request && $this->mailbox->available($request),
        ]);
    }

    public function mailboxCode(Request $request, string $email): ?string
    {
        $code = $request->getSession()->get(self::SESSION_KEY);

        return $code && $code['email'] === $email && $code['expires'] > time() ? $code['code'] : null;
    }
}
