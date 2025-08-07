<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse; // ✅ Ajouté pour le bon type de retour
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Child;

final class ChildController extends AbstractController
{
    #[Route('/api/children', name: 'create_child', methods: ['POST'])]
    public function createChild(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();

        $data = json_decode($request->getContent(), true);

        if (!isset($data['pseudo'], $data['birthdate'])) {
            return $this->json(['error' => 'Champs "pseudo" et "birthdate" requis'], 400);
        }

        try {
            $birthdate = new \DateTimeImmutable($data['birthdate']);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Format de date invalide. Utilise YYYY-MM-DD.'], 400);
        }

        $child = new Child();
        $child->setPseudo($data['pseudo']);
        $child->setBirthdate($birthdate);
        $child->setParent($user);
        
        // Ajout de l'avatar (aléatoire ou spécifié)
        $avatar = $data['avatar'] ?? 'avatar' . rand(1, 12) . '.png';
        $child->setAvatar($avatar);

        $em->persist($child);
        $em->flush();

        return $this->json([
            'message' => 'Enfant créé avec succès',
            'id' => $child->getId(),
            'avatar' => $child->getAvatar()
        ], 201);
    }

    #[Route('/api/children', name: 'get_children', methods: ['GET'])]
    public function getChildren(): JsonResponse
    {
        $user = $this->getUser();

        $data = [];
        foreach ($user->getChildren() as $child) {
            $data[] = [
                'id' => $child->getId(),
                'pseudo' => $child->getPseudo(),
                'birthdate' => $child->getBirthdate(),
                'avatar' => $child->getAvatar(),
                'points' => $child->getPoints() ?? 0
            ];
        }

        return $this->json($data);
    }

            // src/Controller/Api/ChildController.php
    #[Route('/api/children/leaderboard', name: 'children_leaderboard', methods: ['GET'])]
    public function getChildrenLeaderboard(EntityManagerInterface $em): JsonResponse
    {
        $children = $em->getRepository(Child::class)
            ->createQueryBuilder('c')
            ->orderBy('c.points', 'DESC')
            ->setMaxResults(10) // Top 10
            ->getQuery()
            ->getResult();

        $data = array_map(function (Child $child) {
            return [
                'id' => $child->getId(),
                'pseudo' => $child->getPseudo(),
                'avatar' => $child->getAvatar(),
                'points' => $child->getPoints(),
               // Optionnel
            ];
        }, $children);

        return $this->json($data);
    }

    #[Route('/api/children/{id}', name: 'get_child', methods: ['GET'])]
    public function getChild(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $child = $em->getRepository(Child::class)->find($id);

        if(!$child || $child->getParent()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Enfant non trouvé'], 404);
        }
        
        return $this->json([
            'id' => $child->getId(),
            'pseudo' => $child->getPseudo(),
            'birthdate' => $child->getBirthdate()->format('Y-m-d'),
            'avatar' => $child->getAvatar(),
            'points' => $child->getPoints() ?? 0
        ]);
    }







    #[Route('/api/children/{id}', name: 'update_child', methods: ['PUT'])]
    public function updateChild(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $child = $em->getRepository(Child::class)->find($id);

        if (!$child || $child->getParent()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Enfant non trouvé ou accès interdit'], 403);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['pseudo'])) {
            $child->setPseudo($data['pseudo']);
        }

        if (isset($data['birthdate'])) {
            try {
                $birthdate = new \DateTimeImmutable($data['birthdate']);
                $child->setBirthdate($birthdate);
            } catch (\Exception $e) {
                return $this->json(['error' => 'Date invalide. Format attendu: YYYY-MM-DD'], 400);
            }
        }

        $em->flush();

        return $this->json(['message' => 'Enfant mis à jour avec succès']);
    }

    #[Route('/api/children/{id}', name: 'delete_child', methods: ['DELETE'])]
    public function deleteChild(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $child = $em->getRepository(Child::class)->find($id);

        if (!$child || $child->getParent()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Enfant non trouvé ou accès interdit'], 403);
        }

        $em->remove($child);
        $em->flush();

        return $this->json(['message' => 'Enfant supprimé avec succès']);
    }

    #[Route('/api/admin/children/{id}', name: 'admin_delete_child', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteChildAsAdmin(int $id, EntityManagerInterface $em): JsonResponse
    {
        $child = $em->getRepository(Child::class)->find($id);
        if (!$child) {
            return $this->json(['error' => 'Enfant introuvable'], 404);
        }

        $em->remove($child);
        $em->flush();

        return $this->json(['message' => 'Enfant supprimé']);
    }

    #[Route('/api/admin/children', name: 'admin_get_children', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function getAllChildren(EntityManagerInterface $em): JsonResponse
    {
        $children = $em->getRepository(Child::class)->findAll();

        $data = array_map(function (Child $child) {
            return [
                'id' => $child->getId(),
                'pseudo' => $child->getPseudo(),
                'birthdate' => $child->getBirthdate()->format('Y-m-d'),
                'parentId' => $child->getParent()->getId(),
                'parentEmail' => $child->getParent()->getEmail()
            ];
        }, $children);

        return $this->json($data);
    }






}
