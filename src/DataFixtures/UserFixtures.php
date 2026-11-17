<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire(env: 'DEMO_PASSWORD')]
        private readonly string $demoPassword,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $accounts = [
            [
                'email' => 'admin@zenit-mind.test',
                'firstName' => 'Admin',
                'lastName' => 'Démo',
                'roles' => ['ROLE_ADMIN'],
            ],
            [
                'email' => 'formateur@zenit-mind.test',
                'firstName' => 'Formateur',
                'lastName' => 'Démo',
                'roles' => ['ROLE_TRAINER'],
            ],
            [
                'email' => 'apprenant@zenit-mind.test',
                'firstName' => 'Apprenant',
                'lastName' => 'Démo',
                'roles' => ['ROLE_USER'],
            ],
        ];

        $repository = $manager->getRepository(User::class);

        foreach ($accounts as $account) {
            if ($repository->findOneBy(['email' => $account['email']]) !== null) {
                continue;
            }

            $user = new User();
            $user->setEmail($account['email']);
            $user->setFirstName($account['firstName']);
            $user->setLastName($account['lastName']);
            $user->setRoles($account['roles']);
            $user->setIsActive(true);
            $user->setIsVerified(true);

            $user->setPassword(
                $this->passwordHasher->hashPassword(
                    $user,
                    $this->demoPassword,
                )
            );

            $manager->persist($user);
        }

        $manager->flush();
    }
}