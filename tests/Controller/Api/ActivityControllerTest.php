<?php
// tests/Controller/Api/ActivityControllerTest.php
namespace App\Tests\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use App\Entity\Activity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ActivityControllerTest extends WebTestCase
{
    private $client;
    private $em;
    private $passwordHasher;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
    }

    private function createAdminUser(): User
    {
        $adminEmail = 'admin@test.com';

        $existingUser = $this->em->getRepository(User::class)->findOneBy(['email' => $adminEmail]);
        if ($existingUser) {
            return $existingUser;
        }

        $adminUser = new User();
        $adminUser->setEmail($adminEmail);
        $adminUser->setFirstName('Admin');
        $adminUser->setLastName('User');
        $adminUser->setRole('ROLE_ADMIN'); // IMPORTANT : colonne NOT NULL
        $adminUser->setPassword($this->passwordHasher->hashPassword($adminUser, 'password123'));

        $this->em->persist($adminUser);
        $this->em->flush();

        return $adminUser;
    }

    private function getJwtToken(User $user): string
    {
        // Ici on suppose que tu utilises LexikJWTAuthenticationBundle
        $this->client->request('POST', '/api/login', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'email' => $user->getEmail(),
            'password' => 'password123'
        ]));

        $response = json_decode($this->client->getResponse()->getContent(), true);
        return $response['token'] ?? '';
    }

    public function testCreateActivitySuccess(): void
    {
        $adminUser = $this->createAdminUser();
        $token = $this->getJwtToken($adminUser);

        $this->client->request('POST', '/api/activities', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Authorization' => 'Bearer ' . $token
        ], json_encode([
            'title' => 'Nouvelle activité',
            'description' => 'Description de test',
            'image' => 'default.jpg', // IMPORTANT : colonne NOT NULL
        ]));

        $response = $this->client->getResponse();
        $this->assertResponseIsSuccessful();

        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Nouvelle activité', $data['title']);
    }

    public function testCreateActivityMissingFields(): void
    {
        $adminUser = $this->createAdminUser();
        $token = $this->getJwtToken($adminUser);

        $this->client->request('POST', '/api/activities', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Authorization' => 'Bearer ' . $token
        ], json_encode([])); // On envoie rien

        $response = $this->client->getResponse();
        $this->assertEquals(400, $response->getStatusCode());
    }

    public function testGetActivities(): void
    {
        $adminUser = $this->createAdminUser();
        $token = $this->getJwtToken($adminUser);

        $this->client->request('GET', '/api/activities', [], [], [
            'HTTP_Authorization' => 'Bearer ' . $token
        ]);

        $this->assertResponseIsSuccessful();
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($data);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
        $this->em = null; // évite les erreurs de mémoire
    }
}
