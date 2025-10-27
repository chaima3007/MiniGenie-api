<?php
// tests/Controller/Api/WorkControllerTest.php
namespace App\Tests\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Entity\Child;
use App\Entity\Work;
use App\Entity\Activity;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class WorkControllerTest extends WebTestCase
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

    public function testChildCanPostWork(): void
    {
        // 1️⃣ Prépare les entités nécessaires
        $parent = new User();
        $parent->setEmail('parent2@test.com');
        $parent->setPassword('password');
        $parent->setFIRSTNAME('Paul');
        $parent->setLASTNAME('Parent');
        $parent->setROLE('PARENT');
        $this->em->persist($parent);

        $child = new Child();
        $child->setPseudo('Marie');
        $child->setBirthdate(new \DateTimeImmutable('2016-02-01'));
        $child->setParent($parent);
        $this->em->persist($child);

        $activity = new Activity();
        $activity->setTitle('Dessine un animal');
        $activity->setDescription('Faire un dessin d’animal');
        $this->em->persist($activity);

        $this->em->flush();

        // 2️⃣ Connecte le parent
        $this->client->loginUser($parent);

        // 3️⃣ Crée un fichier temporaire simulant une image
        $filePath = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($filePath, 'fake image content');
        $uploadedFile = new UploadedFile($filePath, 'image.png', 'image/png', null, true);

        // 4️⃣ Envoie la requête POST
        $this->client->request('POST', "/api/children/{$child->getId()}/works", [
            'activity_id' => $activity->getId(),
            'comment' => 'Mon dessin préféré'
        ], ['image' => $uploadedFile]);

        // 5️⃣ Vérifie la réponse
        $this->assertResponseStatusCodeSame(200);
        $this->assertStringContainsString('Travail soumis', $this->client->getResponse()->getContent());

        // 6️⃣ Vérifie la présence en BDD
        $work = $this->em->getRepository(Work::class)->findOneBy(['child' => $child]);
        $this->assertNotNull($work);
        $this->assertSame('Mon dessin préféré', $work->getComment());
    }
}
