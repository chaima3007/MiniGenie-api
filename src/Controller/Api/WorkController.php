<?php

namespace App\Controller\Api;

use App\Entity\Child;
use App\Entity\Work;
use App\Repository\ChildRepository;
use App\Entity\Activity;
use App\Repository\ActivityRepository;
use App\Repository\WorkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class WorkController extends AbstractController
{
    #[Route('/api/children/{childId}/works', name: 'submit_work', methods: ['POST'])]
    public function submitWork(int $childId, Request $request, EntityManagerInterface $em, ChildRepository $childRepo, ActivityRepository $activityRepository ): JsonResponse
    {
        $child = $childRepo->find($childId);
        if (!$child) return $this->json(['error' => 'Enfant introuvable.'], 404);

        $activityId = $request->request->get('activity_id'); // il faut que ce soit envoyé par le frontend !
        $activity = $activityRepository->find($activityId);
        if (!$activity) {
            return new JsonResponse(['error' => 'Activité introuvable'], 404);
        }

        $image = $request->files->get('image');
        $comment = $request->request->get('comment');

        if (!$image && !$comment) {
            return $this->json(['error' => 'Une image ou un commentaire est requis.'], 400);
        }

        $filename = null;
        if ($image) {
            $filename = uniqid() . '.' . $image->guessExtension();
            $image->move('uploads/works', $filename);
        }

        $work = new Work();
        $work->setChild($child);
        $work->setComment($comment);
        $work->setImage($filename);
        $work->setIsApproved(false);
        $work->setActivity($activity);
        $work->setCreatedAt(new \DateTimeImmutable());

        $em->persist($work);
        $em->flush();

        return $this->json(['message' => 'Travail soumis pour validation.']);
    }

    #[Route('/api/parent/pending-works', name: 'pending_works', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getPendingWorks(EntityManagerInterface $em): JsonResponse
    {
        $parent = $this->getUser();

        $works = $em->getRepository(Work::class)->createQueryBuilder('w')
            ->join('w.child', 'c')
            ->where('c.parent = :parent')
            ->andWhere('w.isApproved = false')
            ->setParameter('parent', $parent)
            ->orderBy('w.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $data = array_map(function (Work $work) {
            return [
                'id' => $work->getId(),
                'child' => $work->getChild()->getPseudo(),
                'comment' => $work->getComment(),
                'image' => $work->getImage() ? '/uploads/works/' . $work->getImage() : null,
                'createdAt' => $work->getCreatedAt()->format('Y-m-d H:i'),
            ];
        }, $works);

        return $this->json($data);
    }


    // src/Controller/Api/WorkController.php
    #[Route('/api/works/{id}/approve', name: 'approve_work', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function approveWork(int $id, EntityManagerInterface $em): JsonResponse
    {
        $work = $em->getRepository(Work::class)->find($id);
        if (!$work) {
            return $this->json(['error' => 'Travail non trouvé'], 404);
        }

        $parent = $this->getUser();
        if ($work->getChild()->getParent() !== $parent) {
            return $this->json(['error' => 'Non autorisé'], 403);
        }

        $work->setIsApproved(true);
        $work->getChild()->addPoints(5); // Ajoute 5 points
        $em->flush();

        return $this->json([
            'message' => 'Travail approuvé avec succès.',
            'childPoints' => $work->getChild()->getPoints() // Retourne les nouveaux points
        ]);
    }

    // src/Controller/Api/WorkController.php

    #[Route('/api/activities/{id}/validated-works', name: 'api_activity_validated_works', methods: ['GET'])]
    public function getValidatedWorksForActivity(
        int $id,
        WorkRepository $workRepository
    ): JsonResponse {
        $works = $workRepository->findBy([
            'activity' => $id,
            'isApproved' => true,
        ]);

        $data = array_map(function (Work $work) {
            return [
                'id' => $work->getId(),
                'comment' => $work->getComment(),
                'image' => '/uploads/works/' .$work->getImage(),
                'child' => $work->getChild()->getPseudo(),
                'createdAt' => $work->getCreatedAt()->format('Y-m-d H:i'),
            ];
        }, $works);

        return $this->json($data);
    }

}
