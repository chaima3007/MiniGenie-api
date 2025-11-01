<?php
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use App\Entity\User;

class ActivityControllerTest extends WebTestCase
{
    private function createAuthenticatedClient(): \Symfony\Bundle\FrameworkBundle\KernelBrowser
    {
        $client = static::createClient();

        // Récupérer l'utilisateur admin
        $user = self::getContainer()->get('doctrine')
                   ->getRepository(User::class)
                   ->findOneBy(['email' => 'admin@test.local']);

        // Générer le token JWT
        $jwtManager = self::getContainer()->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        // Ajouter l'Authorization header
        $client->setServerParameter('HTTP_Authorization', sprintf('Bearer %s', $token));

        return $client;
    }

    public function testGetActivitiesEndpoint(): void
    {
        $client = $this->createAuthenticatedClient();

        $client->request('GET', '/api/activities');

        $this->assertResponseIsSuccessful();
        $this->assertResponseFormatSame('json');
    }

    public function testGetActivityNotFound(): void
    {
        $client = $this->createAuthenticatedClient();

        $client->request('GET', '/api/activities/999999');

        $this->assertResponseStatusCodeSame(404);
        $this->assertJsonStringEqualsJsonString(
            json_encode(['error' => 'Activité non trouvée.']),
            $client->getResponse()->getContent()
        );
    }
}
