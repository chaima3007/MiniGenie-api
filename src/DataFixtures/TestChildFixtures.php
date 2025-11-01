<?php
namespace App\DataFixtures;

use App\Entity\Child;
use App\Entity\User;
use App\Entity\Activity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class TestChildFixtures extends Fixture
{
    private UserPasswordHasherInterface $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Création du parent
        $parent = new User();
        $parent->setEmail('parent@test.local');
        $parent->setRoles(['ROLE_USER']);
        $parent->setPassword($this->hasher->hashPassword($parent, 'password123'));
        $parent->setFIRSTNAME('Parent');
        $parent->setLASTNAME('Test');
        $parent->setROLE('ROLE_USER');

        $manager->persist($parent);

        // Création de l’enfant
        $child = new Child();
        $child->setPseudo('TestChild');
        $child->setBirthdate(new \DateTimeImmutable('2015-01-01'));
        $child->setParent($parent);

        $manager->persist($child);

        // Création d’une activité
        $activity = new Activity();
        $activity->setTitle('Test Activity');
        $activity->setDescription('Une activité pour les tests');
        $activity->setImage('test-image.png');   // <-- obligatoire
        $activity->setVideo('test-video.mp4');  
        $activity->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($activity);

        $manager->flush();
    }
}
