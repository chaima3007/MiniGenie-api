<?php
// src/Controller/Api/UserController.php
namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface; // ✅ Correct
use App\Entity\User;
use App\Entity\AppReview;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpFoundation\Response;


class UserController extends AbstractController
{
    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    public function me(#[CurrentUser] $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json([
                'message' => 'Authentication required'
            ], 401);
        }

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'roles' => $user->getRoles(),
        ]);
    }

    #[Route('/api/admin/users', name: 'admin_get_users', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function getAllUsers(EntityManagerInterface $em): JsonResponse
    {
        $users = $em->getRepository(User::class)->findAll();

        $data = array_map(function (User $user) {
            return [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'roles' => $user->getRoles(),
            ];
        }, $users);

        return $this->json($data);
    }

    #[Route('/api/admin/users/{id}', name: 'admin_delete_user', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteUser(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $em->getRepository(User::class)->find($id);
        if (!$user) {
            return $this->json(['error' => 'Utilisateur introuvable'], 404);
        }

        $em->remove($user);
        $em->flush();

        return $this->json(['message' => 'Utilisateur supprimé']);
    }

    // src/Controller/Api/UserController.php
    #[Route('/api/validate-password', name: 'validate_password', methods: ['POST'])]
    public function validatePassword(Request $request, UserPasswordHasherInterface $hasher): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $user = $this->getUser();
        
        if (!$user) {
            return $this->json(['valid' => false], 401);
        }

        $isValid = $hasher->isPasswordValid($user, $data['password'] ?? '');
        return $this->json(['valid' => $isValid]);
    }

    #[Route('/api/user/delete', name: 'api_user_delete', methods: ['DELETE'])]
    public function deleteAccount(
        #[CurrentUser] ?User $user,
        EntityManagerInterface $em
    ): JsonResponse {
        if (!$user) {
            return $this->json(['message' => 'Utilisateur non authentifié'], Response::HTTP_UNAUTHORIZED);
        }

        try {
            // Supprimer les avis de l'utilisateur
            $reviews = $em->getRepository(AppReview::class)->findBy(['user' => $user]);
            foreach ($reviews as $review) {
                $em->remove($review);
            }

            // Supprimer tous les enfants et leurs données
            foreach ($user->getChildren() as $child) {
                // Supprimer les travaux
                foreach ($child->getWorks() as $work) {
                    // Supprimer les fichiers images si nécessaire
                    if ($work->getImage() && file_exists('uploads/works/' . $work->getImage())) {
                        unlink('uploads/works/' . $work->getImage());
                    }
                    $em->remove($work);
                }

                // Supprimer les temps d’écran
                foreach ($child->getScreenTimes() as $screenTime) {
                    $em->remove($screenTime);
                }

                // Supprimer les activités sauvegardées
                foreach ($child->getSavedActivities() as $saved) {
                    $em->remove($saved);
                }

                // Supprimer l'enfant
                $em->remove($child);
            }

            // Enfin, supprimer l'utilisateur
            $em->remove($user);
            $em->flush();

            return $this->json(['message' => 'Compte et toutes les données supprimés avec succès']);
        } catch (\Exception $e) {
            return $this->json(['message' => 'Erreur lors de la suppression : ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
}






}