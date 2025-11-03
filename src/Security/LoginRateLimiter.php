<?php


// src/Security/LoginRateLimiter.php
namespace App\Security;

use Symfony\Component\RateLimiter\RateLimiterFactory;

class LoginRateLimiter
{
    private RateLimiterFactory $loginLimiter;

    public function __construct(RateLimiterFactory $loginLimiter)
    {
        $this->loginLimiter = $loginLimiter;
    }

    public function consume(string $email): array
    {
        $limiter = $this->loginLimiter->create($email ?: 'anonymous');
        $limit = $limiter->consume(1);

        if (!$limit->isAccepted()) {
            $retryAfter = $limit->getRetryAfter();
            $seconds = $retryAfter ? $retryAfter->getTimestamp() - time() : 60;

            // ✅ Retourner un tableau au lieu de lever une exception
            return [
                'accepted' => false,
                'retry_after' => $seconds,
                'message' => sprintf('Trop de tentatives de connexion. Réessayez dans %d secondes.', $seconds),
            ];
        }

        return ['accepted' => true];
    }
}
