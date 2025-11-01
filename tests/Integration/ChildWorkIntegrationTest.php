<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use App\Entity\Child;
use App\Entity\Activity;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ChildWorkIntegrationTest extends WebTestCase
{
    private function getJwtToken($client, string $email, string $password): string
    {
        $client->request(
            'POST',
            '/api/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => $email, 'password' => $password])
        );

        $response = json_decode($client->getResponse()->getContent(), true);
        return $response['token'] ?? '';
    }

    public function testCreateChildAndSubmitWork(): void
    {
        $client = static::createClient();

        // Récupérer un parent depuis le container du client
        $parent = $client->getContainer()->get('doctrine')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'parent@test.local']);
        $this->assertNotNull($parent);

        // Générer un token JWT
        $token = $this->getJwtToken($client, $parent->getEmail(), 'password123');
        $this->assertNotEmpty($token);
        $headers = ['HTTP_Authorization' => 'Bearer ' . $token];

        // Créer un enfant via l'API
        $childData = [
            'pseudo' => 'TestChild',
            'birthdate' => '2015-05-10'
        ];

        $client->request(
            'POST',
            '/api/children',
            [],
            [],
            array_merge($headers, ['CONTENT_TYPE' => 'application/json']),
            json_encode($childData)
        );

        $this->assertResponseStatusCodeSame(201);
        $childResponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $childResponse);
        $childId = $childResponse['id'];

        // Récupérer une activité
        $activity = $client->getContainer()->get('doctrine')
            ->getRepository(Activity::class)
            ->findOneBy([]);
        $this->assertNotNull($activity);

        // Créer un fichier image temporaire
        $tmpFile = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($tmpFile, 'fake image content');
        $uploadedFile = new UploadedFile($tmpFile, 'test-image.png', 'image/png', null, true);

        // Soumettre un travail via l'API
        $client->request(
            'POST',
            "/api/children/{$childId}/works",
            ['activity_id' => $activity->getId(), 'comment' => 'Mon premier travail'],
            ['image' => $uploadedFile],
            $headers
        );

        $this->assertResponseIsSuccessful();
        $workResponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('message', $workResponse);
        $this->assertEquals('Travail soumis pour validation.', $workResponse['message']);

        // Vérifier en BDD que le travail a bien été enregistré
        $childEntity = $client->getContainer()->get('doctrine')
            ->getRepository(Child::class)
            ->find($childId);

        $this->assertCount(1, $childEntity->getWorks());
        $work = $childEntity->getWorks()->first();
        $this->assertEquals('Mon premier travail', $work->getComment());
        $this->assertNotNull($work->getImage());

        // Supprimer le fichier temporaire
        unlink($tmpFile);
    }
}
