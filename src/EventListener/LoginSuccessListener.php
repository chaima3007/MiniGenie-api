<?php
// src/EventListener/LoginSuccessListener.php
namespace App\EventListener;

use App\Security\LoginRateLimiter;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class LoginSuccessListener
{
    private LoginRateLimiter $rateLimiter;

    public function __construct(LoginRateLimiter $rateLimiter)
    {
        $this->rateLimiter = $rateLimiter;
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        
        // Réinitialiser le compteur pour cet utilisateur après une connexion réussie
        if ($user) {
            $this->rateLimiter->resetUser($user->getUserIdentifier());
        }
        
        // Note: Le compteur IP n'est pas réinitialisé intentionnellement
        // pour protéger contre les attaques sur plusieurs comptes depuis la même IP
    }
}