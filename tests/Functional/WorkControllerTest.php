<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use App\Entity\Child;
use App\Entity\Activity;
use App\Entity\Work;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class WorkControllerTest extends WebTestCase
{
    public function testSubmitWork(): void
    {
        $client = static::createClient();

        $parent = $this->getContainer()->get('doctrine')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'parent@test.local']);
        $client->loginUser($parent);

        $child = $this->getContainer()->get('doctrine')
            ->getRepository(Child::class)
            ->findOneBy([]);

        $activity = $this->getContainer()->get('doctrine')
            ->getRepository(Activity::class)
            ->findOneBy([]);

        // Création d’un fichier temporaire pour l’upload
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, 'fake image content');
        $image = new UploadedFile($path, 'test-image.png', 'image/png', null, true);

        $client->request(
            'POST',
            '/api/children/' . $child->getId() . '/works',
            ['activity_id' => $activity->getId(), 'comment' => 'Mon commentaire'],
            ['image' => $image]
        );

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('Travail soumis pour validation.', $response['message']);
    }

    public function testApproveWork(): void
    {
        $client = static::createClient();

        $parent = $this->getContainer()->get('doctrine')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'parent@test.local']);
        $client->loginUser($parent);

        $child = $this->getContainer()->get('doctrine')
            ->getRepository(Child::class)
            ->findOneBy([]);

        $activity = $this->getContainer()->get('doctrine')
            ->getRepository(Activity::class)
            ->findOneBy([]);

        $work = new Work();
        $work->setChild($child);
        $work->setActivity($activity);
        $work->setComment('Test work');
        $work->setIsApproved(false);
        $work->setCreatedAt(new \DateTimeImmutable());

        $em = $this->getContainer()->get('doctrine')->getManager();
        $em->persist($work);
        $em->flush();

        $client->request('POST', '/api/works/' . $work->getId() . '/approve');

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('childPoints', $response);
        $this->assertEquals(5, $response['childPoints']);
    }
}
