<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

final class DemoPasswordReset
{
    public function __construct(
        private UserRepository $users,
        #[Autowire(service: 'cache.app')] private CacheItemPoolInterface $cache,
        #[Autowire('%kernel.environment%')] private string $environment,
    ) {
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

    public function send(string $email): void
    {
        $user = $this->users->loadUserByIdentifier($email);
        if (!$user || !$user->isActive()) {
            return;
        }

        $item = $this->cache->getItem($this->key($user));
        $item->set([
            'token' => bin2hex(random_bytes(32)),
            'password' => hash('sha256', $user->getPassword()),
        ])->expiresAfter(1800);
        $this->cache->save($item);
    }

    public function message(string $email): ?array
    {
        $user = $this->users->loadUserByIdentifier($email);
        $token = $user ? $this->token($user) : null;

        return $token !== null ? ['id' => $user->getId(), 'token' => $token] : null;
    }

    public function account(int $id, string $token): ?User
    {
        $user = $this->users->find($id);
        $expected = $user ? $this->token($user) : null;

        return $expected !== null && hash_equals($expected, $token) ? $user : null;
    }

    public function remove(User $user): void
    {
        $this->cache->deleteItem($this->key($user));
    }

    private function token(User $user): ?string
    {
        $message = $this->cache->getItem($this->key($user))->get();
        if (!$user->isActive() || !$message || !hash_equals($message['password'], hash('sha256', $user->getPassword()))) {
            return null;
        }

        return $message['token'];
    }

    private function key(User $user): string
    {
        return 'demo_password_reset.'.$user->getId();
    }
}
