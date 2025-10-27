<?php
// src/EventListener/LoginFailureListener.php
namespace App\EventListener;

use App\Security\LoginRateLimiter;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

class LoginFailureListener
{
    private LoginRateLimiter $rateLimiter;

    public function __construct(LoginRateLimiter $rateLimiter)
    {
        $this->rateLimiter = $rateLimiter;
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();
        $credentials = $event->getPassport()->getBadges()[0] ?? null;

        // Limiter par IP
        $ipLimit = $this->rateLimiter->consumeForIp($request);

        // Limiter par utilisateur si l'email est disponible
        if ($credentials && method_exists($credentials, 'getUserIdentifier')) {
            $userIdentifier = $credentials->getUserIdentifier();
            $userLimit = $this->rateLimiter->consumeForUser($userIdentifier);
        }

        // Vous pouvez logger ou traiter les limites si nécessaire
        if ($ipLimit->isAccepted() === false || (isset($userLimit) && $userLimit->isAccepted() === false)) {
            // L'utilisateur est limité, l'authentification échouera automatiquement
        }
    }
}