<?php
// src/Security/LoginRateLimiter.php
namespace App\Security;

use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\HttpFoundation\Request;

class LoginRateLimiter
{
    private RateLimiterFactory $ipLimiterFactory;
    private RateLimiterFactory $userLimiterFactory;

    public function __construct(RateLimiterFactory $ipLimiterFactory, RateLimiterFactory $userLimiterFactory)
    {
        $this->ipLimiterFactory = $ipLimiterFactory;
        $this->userLimiterFactory = $userLimiterFactory;
    }

    public function consumeForIp(Request $request, int $tokens = 1)
    {
        $ip = $request->getClientIp() ?? 'unknown';
        $limiter = $this->ipLimiterFactory->create($ip);
        return $limiter->consume($tokens);
    }

    public function consumeForUser(string $userIdentifier, int $tokens = 1)
    {
        $limiter = $this->userLimiterFactory->create($userIdentifier);
        return $limiter->consume($tokens);
    }

    public function resetUser(string $userIdentifier): void
    {
        $this->userLimiterFactory->create($userIdentifier)->reset();
    }
}
