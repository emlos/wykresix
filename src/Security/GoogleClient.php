<?php

namespace App\Security;

use League\OAuth2\Client\Provider\Google;

final class GoogleClient extends Google
{
    protected function getPkceMethod(): string
    {
        return self::PKCE_METHOD_S256;
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function redirectUri(): string
    {
        return $this->redirectUri;
    }
}
