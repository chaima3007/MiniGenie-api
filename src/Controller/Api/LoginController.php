<?php
// src/Controller/Api/LoginController.php
namespace App\Controller\Api;

use App\Security\LoginRateLimiter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

class LoginController extends AbstractController
{
    private LoginRateLimiter $limiter;
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $passwordHasher;
    private JWTTokenManagerInterface $jwtManager;

    public function __construct(
        LoginRateLimiter $limiter,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        JWTTokenManagerInterface $jwtManager
    ) {
        $this->limiter = $limiter;
        $this->em = $em;
        $this->passwordHasher = $passwordHasher;
        $this->jwtManager = $jwtManager;
    }

    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        // 1️⃣ Vérifie le rate limiter
        $limitResult = $this->limiter->consume($email);
        if (!$limitResult['accepted']) {
            return $this->json([
                'code' => 429,
                'message' => $limitResult['message'],
            ], 429);
        }

        // 2️⃣ Vérifie les identifiants
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        if (!$user || !$this->passwordHasher->isPasswordValid($user, $password)) {
            return $this->json(['code' => 401, 'message' => 'Invalid credentials.'], 401);
        }

        // 3️⃣ Génère le token JWT
        $token = $this->jwtManager->create($user);

        return $this->json(['token' => $token]);
    }
}
