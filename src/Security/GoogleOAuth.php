<?php

namespace App\Security;

use GuzzleHttp\Exception\GuzzleException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final class GoogleOAuth
{
    private const SESSION_KEY = 'google_oauth';

    public function __construct(private GoogleClient $client)
    {
    }

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    public function matchesRedirect(Request $request): bool
    {
        return $request->getUriForPath('/oauth/google/callback') === $this->client->redirectUri();
    }

    public function redirect(Request $request, ?int $linkUser = null): RedirectResponse
    {
        $url = $this->client->getAuthorizationUrl(['prompt' => 'select_account']);
        $request->getSession()->set(self::SESSION_KEY, [
            'state' => $this->client->getState(),
            'verifier' => $this->client->getPkceCode(),
            'link_user' => $linkUser,
            'expires' => time() + 600,
        ]);

        return new RedirectResponse($url);
    }

    public function isLinking(Request $request): bool
    {
        return $request->hasPreviousSession() && isset($request->getSession()->get(self::SESSION_KEY)['link_user']);
    }

    public function finish(Request $request, ?int $linkUser = null): GoogleUser
    {
        $flow = $request->getSession()->remove(self::SESSION_KEY);
        $code = $request->query->getString('code');
        if (!$this->isConfigured() || !$this->matchesRedirect($request) || !$flow
            || $flow['link_user'] !== $linkUser || $flow['expires'] <= time()
            || !hash_equals($flow['state'], $request->query->getString('state')) || $code === '') {
            throw new CustomUserMessageAuthenticationException('Logowanie przez Google zostało anulowane lub wygasło. Spróbuj ponownie.');
        }

        $this->client->setPkceCode($flow['verifier']);
        try {
            $token = $this->client->getAccessToken('authorization_code', ['code' => $code]);
            $profile = $this->client->getResourceOwner($token);
        } catch (IdentityProviderException|GuzzleException|\UnexpectedValueException) {
            throw new CustomUserMessageAuthenticationException('Nie udało się potwierdzić konta Google.');
        }

        $claims = $profile->toArray();
        $email = $claims['email'] ?? null;
        $subject = $claims['sub'] ?? null;
        if (($claims['email_verified'] ?? false) !== true || !is_string($email) || strlen($email) > 254
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($subject) || $subject === '' || strlen($subject) > 255) {
            throw new CustomUserMessageAuthenticationException('Google nie potwierdziło adresu e-mail.');
        }

        return $profile;
    }
}
