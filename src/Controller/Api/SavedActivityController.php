<?php


namespace App\Controller\Api;

use App\Entity\SavedActivity; // ✅ Entité à ne pas oublier
use App\Repository\ChildRepository;
use App\Repository\ActivityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route; // ✅ Attention : utilise Annotation et pas Attribute si tu utilises les annotations classiques (à ajuster selon ton projet)


final class SavedActivityController extends AbstractController
{
    // sauvgarder une activité pour un enfant
    #[Route('/api/children/{childId}/save/{activityId}', name: 'save_activity', methods: ['POST'])]
    public function saveActivity(
        int $childId,
        int $activityId,
        ChildRepository $childRepo,
        ActivityRepository $activityRepo,
        EntityManagerInterface $em
    ): JsonResponse {
        $child = $childRepo->find($childId);
        $activity = $activityRepo->find($activityId);

        if (!$child || !$activity) {
            return $this->json(['error' => 'Enfant ou activité introuvable.'], 404);
        }

        $saved = new SavedActivity();
        $saved->setChild($child);
        $saved->setActivity($activity);
        $saved->setCreatedAt(new \DateTimeImmutable());

        $em->persist($saved);
        $em->flush();

        return $this->json(['message' => 'Activité sauvegardée avec succès.']);
    }

    // récupérer les activités sauvegardées pour un enfant
    #[Route('/api/children/{id}/saved', name: 'get_saved_activities', methods: ['GET'])]
    public function getSavedActivities(int $id, ChildRepository $repo): JsonResponse
    {
        $child = $repo->find($id);
        if (!$child) {
            return $this->json(['error' => 'Enfant introuvable.'], 404);
        }

        $data = [];
        foreach ($child->getSavedActivities() as $saved) {
            $activity = $saved->getActivity();
            $data[] = [
                'id' => $activity->getId(),
                'title' => $activity->getTitle(),
                'image' => '/uploads/activities/images/' . $activity->getImage(),
            ];
        }

        return $this->json($data);
    }

    // vérifier si une activité est sauvegardée pour un enfant
    #[Route('/api/children/{childId}/save/{activityId}', name: 'check_saved_activity', methods: ['GET'])]
    public function isSaved(int $childId, int $activityId, ChildRepository $childRepo, ActivityRepository $activityRepo): JsonResponse
    {
        $child = $childRepo->find($childId);
        $activity = $activityRepo->find($activityId);

        if (!$child || !$activity) {
            return $this->json(['saved' => false], 404);
        }

        $saved = $child->getSavedActivities()->filter(
            fn($s) => $s->getActivity()->getId() === $activityId
        );

        return $this->json(['saved' => !$saved->isEmpty()]);
    }


    // supprimer une activité sauvegardée
    #[Route('/api/children/{childId}/saved/{activityId}', name: 'delete_saved_activity', methods: ['DELETE'])]
    public function deleteSavedActivity(
        int $childId,
        int $activityId,
        ChildRepository $childRepo,
        ActivityRepository $activityRepo,
        EntityManagerInterface $em
    ): JsonResponse {
        $child = $childRepo->find($childId);
        $activity = $activityRepo->find($activityId);
        if (!$child || !$activity) {
            return $this->json(['error' => 'Enfant ou activité introuvable.'], 404);
        }
        $saved = $em->getRepository(SavedActivity::class)->findOneBy([
            'child' => $child,
            'activity' => $activity,
        ]);
        if (!$saved) {
            return $this->json(['error' => 'Activité sauvegardée non trouvée.'], 404);
        }
        $em->remove($saved);
        $em->flush();
        return $this->json(['message' => 'Activité sauvegardée supprimée avec succès.']);

    }





}

