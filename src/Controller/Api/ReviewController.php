<?php
// src/Controller/Api/ReviewController.php
namespace App\Controller\Api;

use App\Entity\AppReview;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class ReviewController extends AbstractController
{
    #[Route('/api/reviews', name: 'api_create_review', methods: ['POST'])]
    public function createReview(
        Request $request,
        EntityManagerInterface $em,
        #[CurrentUser] ?User $user
    ): JsonResponse {
        if (!$user) {
            return $this->json(['error' => 'Authentication required'], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['rating']) || $data['rating'] < 1 || $data['rating'] > 5) {
            return $this->json(['error' => 'Rating must be between 1 and 5'], 400);
        }

        $review = new AppReview();
        $review->setUser($user);
        $review->setRating($data['rating']);
        $review->setComment($data['comment'] ?? null);

        $em->persist($review);
        $em->flush();

        return $this->json([
            'message' => 'Review submitted successfully',
            'review' => [
                'id' => $review->getId(),
                'rating' => $review->getRating(),
                'comment' => $review->getComment(),
                'createdAt' => $review->getCreatedAt()->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    #[Route('/api/reviews/me', name: 'api_get_my_review', methods: ['GET'])]
    public function getMyReview(
        EntityManagerInterface $em,
        #[CurrentUser] ?User $user
    ): JsonResponse {
        if (!$user) {
            return $this->json(['error' => 'Authentication required'], 401);
        }

        $review = $em->getRepository(AppReview::class)->findOneBy(['user' => $user]);

        if (!$review) {
            return $this->json(['message' => 'No review submitted yet']);
        }

        return $this->json([
            'review' => [
                'id' => $review->getId(),
                'rating' => $review->getRating(),
                'comment' => $review->getComment(),
                'createdAt' => $review->getCreatedAt()->format('Y-m-d H:i:s'),
            ]
        ]);
    }
}