<?php
// src/EventListener/LoginSuccessListener.php
namespace App\EventListener;

use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use App\Security\LoginRateLimiter;

class LoginSuccessListener
{
    private LoginRateLimiter $limiter;

    public function __construct(LoginRateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function onLoginSuccess(LoginSuccessEvent $event)
    {
        $request = $event->getRequest();
        $data = json_decode($request->getContent() ?? '', true);
        $identifier = $data['email'] ?? $data['username'] ?? null;
        if ($identifier) {
            $this->limiter->resetUser((string)$identifier);
        }
    }
}
