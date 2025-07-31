<?php

namespace App\Controller\Api;

use App\Entity\Activity;
use App\Repository\ActivityRepository;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use App\Entity\Category;

final class ActivityController extends AbstractController
{
// src/Controller/Api/ActivityController.php
    // post pour créer une activité
    #[Route('/api/activities', name: 'create_activity', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function createActivity(Request $request, EntityManagerInterface $em, CategoryRepository $categoryRepo): JsonResponse
    {
        $title = $request->request->get('title');
        $description = $request->request->get('description');
        $categoryId = $request->request->get('category_id');
        $imageFile = $request->files->get('image');
        $videoFile = $request->files->get('video');

        if (!$title || !$description || !$categoryId || !$imageFile || !$videoFile) {
            return $this->json(['error' => 'Tous les champs sont requis.'], 400);
        }

        $category = $categoryRepo->find($categoryId);
        if (!$category) {
            return $this->json(['error' => 'Catégorie introuvable.'], 404);
        }

        // Gérer l’upload de l’image
        $imageFilename = uniqid().'.'.$imageFile->guessExtension();
        $imageFile->move('uploads/activities/images', $imageFilename);

        // Gérer l’upload de la vidéo
        $videoFilename = uniqid().'.'.$videoFile->guessExtension();
        $videoFile->move('uploads/activities/videos', $videoFilename);

        $activity = new Activity();
        $activity->setTitle($title);
        $activity->setDescription($description);
        $activity->setImage($imageFilename); // juste le nom
        $activity->setVideo($videoFilename); // juste le nom
        $activity->setCategory($category);
        $activity->setCreatedAt(new \DateTimeImmutable());

        $em->persist($activity);
        $em->flush();

        return $this->json(['message' => 'Activité créée avec succès.'], 201);
    }
    // get pour lister les activités
    #[Route('/api/activities', name: 'get_activities', methods: ['GET'])]
    public function getActivities(
        Request $request,
        ActivityRepository $activityRepo,
        CategoryRepository $categoryRepo
    ): JsonResponse {
        $categoryId = $request->query->get('category');

        if ($categoryId) {
            $category = $categoryRepo->find($categoryId);
            if (!$category) {
                return $this->json(['error' => 'Catégorie introuvable.'], 404);
            }

            $activities = $activityRepo->findBy(['category' => $category]);
        } else {
            $activities = $activityRepo->findAll();
        }

        $data = array_map(function ($activity) {
            return [
                'id' => $activity->getId(),
                'title' => $activity->getTitle(),
                'description' => $activity->getDescription(),
                'image' => '/uploads/activities/images/' . $activity->getImage(),
                'video' => '/uploads/activities/videos/' . $activity->getVideo(),
                'category' => $activity->getCategory() ? [
                    'id' => $activity->getCategory()->getId(),
                    'name' => $activity->getCategory()->getName(),
                ] : null,

                'createdAt' => $activity->getCreatedAt()->format('Y-m-d H:i'),
            ];
        }, $activities);

        return $this->json($data);
    }


    //put pour mettre à jour une activité
    #[Route('/api/activities/{id}', name: 'update_activity', methods: ['PUT', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function updateActivity(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        ActivityRepository $activityRepo,
        CategoryRepository $categoryRepo
    ): JsonResponse {
        $activity = $activityRepo->find($id);
        if (!$activity) {
            return $this->json(['error' => 'Activité non trouvée.'], 404);
        }

        $title = $request->request->get('title', $activity->getTitle());
        $description = $request->request->get('description', $activity->getDescription());
        $categoryId = $request->request->get('category_id');

        if ($categoryId) {
            $category = $categoryRepo->find($categoryId);
            if (!$category) {
                return $this->json(['error' => 'Catégorie invalide.'], 400);
            }
            $activity->setCategory($category);
        }

        if ($image = $request->files->get('image')) {
            $imageFilename = uniqid().'.'.$image->guessExtension();
            $image->move('uploads/activities/images', $imageFilename);
            $activity->setImage($imageFilename);
        }

        if ($video = $request->files->get('video')) {
            $videoFilename = uniqid().'.'.$video->guessExtension();
            $video->move('uploads/activities/videos', $videoFilename);
            $activity->setVideo($videoFilename);
        }

        $activity->setTitle($title);
        $activity->setDescription($description);

        $em->flush();

        return $this->json(['message' => 'Activité mise à jour avec succès.']);
    }

    // delete pour supprimer une activité
    #[Route('/api/activities/{id}', name: 'delete_activity', methods: ['DELETE'])]
    public function deleteActivity(
        int $id,
        EntityManagerInterface $em,
        ActivityRepository $repo
    ): JsonResponse {
        $activity = $repo->find($id);
        if (!$activity) {
            return $this->json(['error' => 'Activité non trouvée.'], 404);
        }

        $em->remove($activity);
        $em->flush();

        return $this->json(['message' => 'Activité supprimée avec succès.']);
    }

    // get pour afficher une activité spécifique
    #[Route('/api/activities/{id}', name: 'get_activity', methods: ['GET'])]
    public function getActivity(int $id, ActivityRepository $repo): JsonResponse
    {
        $activity = $repo->find($id);
        if (!$activity) {
            return $this->json(['error' => 'Activité non trouvée.'], 404);
        }

        return $this->json([
            'id' => $activity->getId(),
            'title' => $activity->getTitle(),
            'description' => $activity->getDescription(),
            'image' => '/uploads/activities/images/' . $activity->getImage(),
            'video' => '/uploads/activities/videos/' . $activity->getVideo(),
            'category' => $activity->getCategory()?->getName(),
            'createdAt' => $activity->getCreatedAt()->format('Y-m-d H:i'),
        ]);
    }




}
