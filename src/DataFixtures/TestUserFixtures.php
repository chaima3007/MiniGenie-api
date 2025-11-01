<?php
// src/DataFixtures/TestUserFixtures.php
namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class TestUserFixtures extends Fixture
{
    private UserPasswordHasherInterface $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public function load(ObjectManager $manager): void
    {
        $admin = new User();
        $admin->setEmail('admin@test.local');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'password123'));

        // Champs obligatoires
        $admin->setFIRSTNAME('Admin');
        $admin->setLASTNAME('Test');
        $admin->setROLE('ROLE_ADMIN'); // si nécessaire pour ton code

        $manager->persist($admin);

        $manager->flush();
    }

}
