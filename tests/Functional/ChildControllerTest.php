<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use App\Entity\Child;

class ChildControllerTest extends WebTestCase
{
    public function testCreateChild(): void
    {
        $client = static::createClient();

        // Récupérer un parent depuis les fixtures
        $parent = $this->getContainer()->get('doctrine')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'parent@test.local']);

        $client->loginUser($parent);

        $client->request(
            'POST',
            '/api/children',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'pseudo' => 'TestChild',
                'birthdate' => '2015-01-01'
            ])
        );

        $response = json_decode($client->getResponse()->getContent(), true);

        $this->assertResponseStatusCodeSame(201);
        $this->assertArrayHasKey('id', $response);
        $this->assertArrayHasKey('avatar', $response);
        $this->assertEquals('Enfant créé avec succès', $response['message']);
    }

    public function testGetChildren(): void
    {
        $client = static::createClient();
        $parent = $this->getContainer()->get('doctrine')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'parent@test.local']);
        $client->loginUser($parent);

        $client->request('GET', '/api/children');
        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);

        $this->assertIsArray($response);
        $this->assertNotEmpty($response);
        $this->assertArrayHasKey('pseudo', $response[0]);
    }
}
