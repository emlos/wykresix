<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

final class DemoMailboxAccess
{
    public function __construct(#[Autowire('%kernel.environment%')] private string $environment)
    {
    }

    public function available(Request $request): bool
    {
        return in_array($this->environment, ['dev', 'test'], true)
            && in_array($request->getHost(), ['127.0.0.1', 'localhost', '[::1]'], true)
            && !$request->headers->has('Forwarded')
            && !$request->headers->has('X-Forwarded-For')
            && !$request->headers->has('X-Forwarded-Host')
            && (in_array($request->server->get('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
                || getenv('WYKS_LOCAL_DOCKER') === '1');
    }
}
