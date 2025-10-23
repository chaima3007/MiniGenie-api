<?php

// src/Controller/Api/ScreenTimeController.php

namespace App\Controller\Api;

use App\Entity\ScreenTime;
use App\Entity\Child;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;


#[Route('/api/screen-time')]
class ScreenTimeController extends AbstractController
{
    #[Route('/{id}', name: 'api_screen_time_get', methods: ['GET'])]
    public function getScreenTime(Child $child): JsonResponse
    {
        // $this->denyAccessUnlessGranted('PARENT_ACCESS', $child);

        $screenTimes = [];
        foreach ($child->getScreenTimes() as $screenTime) {
            $screenTimes[] = [
                'date' => $screenTime->getDate()->format('Y-m-d'),
                'timeAllowed' => $screenTime->getTimeAllowed(),
                'timeSpent' => $screenTime->getTimeSpent(),
            ];
        }

        return $this->json([
            'childId' => $child->getId(),
            'screenTimes' => $screenTimes,
        ]);
    }

    #[Route('/{id}/update', name: 'api_screen_time_update', methods: ['POST'])]
    public function updateScreenTime(
        Child $child,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        // $this->denyAccessUnlessGranted('PARENT_ACCESS', $child);

        $data = json_decode($request->getContent(), true);

        if (!isset($data['date'], $data['timeAllowed'])) {
            return $this->json(['error' => 'Date and timeAllowed are required'], 400);
        }

        try {
            $date = new \DateTime($data['date']);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Invalid date format'], 400);
        }

        $screenTime = $em->getRepository(ScreenTime::class)->findOneBy([
            'child' => $child,
            'date' => $date,
        ]);

        if (!$screenTime) {
            $screenTime = new ScreenTime();
            $screenTime->setChild($child);
            $screenTime->setDate($date);
            $em->persist($screenTime);
        }

        $screenTime->setTimeAllowed((int)$data['timeAllowed']);
        $em->flush();

        return $this->json(['message' => 'Screen time updated successfully']);
    }

    #[Route('/{id}/add-time', name: 'api_screen_time_add', methods: ['POST'])]
    public function addSpentTime(
        Child $child,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['minutes'])) {
            return $this->json(['error' => 'Minutes are required'], 400);
        }

        $today = new \DateTime();
        $screenTime = $em->getRepository(ScreenTime::class)->findOneBy([
            'child' => $child,
            'date' => $today,
        ]);

        if (!$screenTime) {
            $screenTime = new ScreenTime();
            $screenTime->setChild($child);
            $screenTime->setDate($today);
            $screenTime->setTimeAllowed(60); // Valeur par défaut
            $em->persist($screenTime);
        }

        $screenTime->setTimeSpent($screenTime->getTimeSpent() + (int)$data['minutes']);
        $em->flush();

        return $this->json([
            'timeSpent' => $screenTime->getTimeSpent(),
            'timeAllowed' => $screenTime->getTimeAllowed(),
        ]);
    }

    // src/Controller/Api/ScreenTimeController.php

    #[Route('/{id}/check', name: 'api_screen_time_check', methods: ['GET'])]
    public function checkScreenTime(Child $child, EntityManagerInterface $em): JsonResponse
    {
        $today = new \DateTime();

        $screenTime = $em->getRepository(ScreenTime::class)->findOneBy([
            'child' => $child,
            'date' => $today,
        ]);

        if (!$screenTime) {
            return $this->json([
                'allowed' => true,
                'timeSpent' => 0,
                'timeAllowed' => 60, // Valeur par défaut
            ]);
        }

        return $this->json([
            'allowed' => $screenTime->getTimeSpent() < $screenTime->getTimeAllowed(),
            'timeSpent' => $screenTime->getTimeSpent(),
            'timeAllowed' => $screenTime->getTimeAllowed(),
        ]);
    }

}