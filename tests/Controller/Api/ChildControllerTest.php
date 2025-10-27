<?php
// tests/Controller/Api/ChildControllerTest.php
namespace App\Tests\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use App\Entity\Child;
use Doctrine\ORM\EntityManagerInterface;

class ChildControllerTest extends WebTestCase
{
    private $client;
    private $em;

    protected function setUp(): void
    {
        $this->client = static::createClient([], [
            'HTTP_ACCEPT' => 'application/json'
        ]);

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testParentCanCreateChild(): void
    {
        // 1️⃣ Crée un utilisateur parent
        $user = new User();
        $user->setEmail('parent@test.com');
        $user->setPassword('password');
        $user->setFIRSTNAME('Jean');
        $user->setLASTNAME('Parent');
        $user->setROLE('PARENT');
        $this->em->persist($user);
        $this->em->flush();

        // 2️⃣ Simule la connexion du parent
        $this->client->loginUser($user);

        // 3️⃣ Envoie la requête POST
        $this->client->request('POST', '/api/children', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'pseudo' => 'PetitJean',
            'birthdate' => '2015-06-12'
        ]));

        // 4️⃣ Vérifie que tout fonctionne
        $this->assertResponseStatusCodeSame(201);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertSame('PetitJean', $this->em->getRepository(Child::class)->find($responseData['id'])->getPseudo());
    }
}
