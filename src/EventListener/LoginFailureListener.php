<?php
// src/EventListener/LoginFailureListener.php
namespace App\EventListener;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use App\Security\LoginRateLimiter;

class LoginFailureListener
{
    private LoginRateLimiter $limiter;

    public function __construct(LoginRateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function onLoginFailure(LoginFailureEvent $event)
    {
        $request = $event->getRequest();

        // consume for IP
        $ipLimit = $this->limiter->consumeForIp($request);
        // try to extract submitted username/email
        $data = json_decode($request->getContent() ?? '', true);
        $identifier = $data['email'] ?? $data['username'] ?? null;

        $userLimit = null;
        if ($identifier) {
            $userLimit = $this->limiter->consumeForUser((string)$identifier);
        }

        // decide response if limit exceeded
        if (!$ipLimit->isAccepted() || ($userLimit && !$userLimit->isAccepted())) {
            // optionally log here
            $response = new JsonResponse([
                'error' => 'Trop de tentatives. Réessayez plus tard.'
            ], Response::HTTP_TOO_MANY_REQUESTS);
            $event->setResponse($response);
        }
        // otherwise leave: authentication failure handler (JWT) will produce 401
    }
}
