<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class GoogleAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private GoogleOAuth $google,
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function supports(Request $request): bool
    {
        return $request->attributes->get('_route') === 'app_google_callback' && !$this->google->isLinking($request);
    }

    public function authenticate(Request $request): Passport
    {
        $profile = $this->google->finish($request);

        return new SelfValidatingPassport(new UserBadge($profile->getId(), fn () => $this->account($profile)));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): Response
    {
        $request->getSession()->set('google_verified', ['email' => $token->getUserIdentifier(), 'at' => time()]);

        return new RedirectResponse($this->urls->generate('app_dashboard'));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $request->getSession()->getFlashBag()->add('google_error', $exception instanceof CustomUserMessageAuthenticationException
            ? $exception->getMessageKey() : 'Nie udało się zalogować przez Google.');

        return new RedirectResponse($this->urls->generate('app_login'));
    }

    private function account(GoogleUser $profile): User
    {
        $user = $this->users->findOneBy(['googleId' => $profile->getId()]);
        if ($user) {
            return $user;
        }

        $email = $profile->getEmail();
        if ($this->users->loadUserByIdentifier($email)) {
            throw new CustomUserMessageAuthenticationException('Konto z tym e-mailem już istnieje. Zaloguj się hasłem i połącz Google w profilu.');
        }

        $user = new User();
        $user->setGoogleId($profile->getId());
        $user->setEmail($email);
        $firstName = trim($profile->getFirstName() ?? '');
        $user->setFirstName($firstName !== '' ? mb_substr($firstName, 0, 100) : 'Użytkownik');
        $lastName = trim($profile->getLastName() ?? '');
        $user->setLastName($lastName !== '' ? mb_substr($lastName, 0, 100) : null);
        $username = preg_replace('/[^a-z0-9._-]/i', '', strstr($email, '@', true)) ?: 'google';
        $user->setUsername(strtolower(substr($username, 0, 30)).'-'.bin2hex(random_bytes(5)));
        $this->entityManager->persist($user);

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw new CustomUserMessageAuthenticationException('Nie udało się utworzyć konta. Spróbuj ponownie.');
        }

        return $user;
    }
}
