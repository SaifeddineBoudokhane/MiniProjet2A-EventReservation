<?php
namespace App\DataFixtures;

use App\Entity\Admin;
use App\Repository\AdminRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminFixture extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AdminRepository $adminRepository
    ) {}

    public function load(ObjectManager $manager): void
    {
        if ($this->adminRepository->findOneBy([])) {
            return; // An admin already exists.
        }

        $admin = new Admin();
        $admin->setUsername('admin');
        $hashed = $this->passwordHasher->hashPassword($admin, 'change-me');
        $admin->setPassword($hashed);

        $manager->persist($admin);
        $manager->flush();
    }
}
