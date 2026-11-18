<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Faker\Factory;

final class UserFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire(env: 'DEMO_ADMIN_PASSWORD')]
        private readonly string $adminPassword,
        #[Autowire(env: 'DEMO_TRAINER_PASSWORD')]
        private readonly string $trainerPassword,
        #[Autowire(env: 'DEMO_LEARNER_PASSWORD')]
        private readonly string $learnerPassword,
        #[Autowire(env: 'DEMO_PASSWORD')]
        private readonly string $demoPassword,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $faker->seed(2026);

        // Comptes fixes pour les tests de connexion.
        $accounts = [
            [
                'email' => 'admin@zenit-mind.test',
                'firstName' => 'Admin',
                'lastName' => 'Démo',
                'roles' => ['ROLE_ADMIN'],
            ],
            [
                'email' => 'jordandiognenkemdjo@gmail.com',
                'firstName' => 'Nkemdjo',
                'lastName' => 'Jordan',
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

        // 10 formateurs et 20 apprenants supplémentaires.
        foreach ([
            ['role' => 'ROLE_TRAINER', 'count' => 10],
            ['role' => 'ROLE_USER', 'count' => 20],
        ] as $group) {
            for ($i = 0; $i < $group['count']; ++$i) {
                $accounts[] = [
                    'email' => $faker->unique()->userName().'@zenit-mind.test',
                    'firstName' => $faker->firstName(),
                    'lastName' => $faker->lastName(),
                    'roles' => [$group['role']],
                ];
            }
        }

        $repository = $manager->getRepository(User::class);

        foreach ($accounts as $account) {
            $user = $repository->findOneBy([
                'email' => $account['email'],
            ]);

            if ($user !== null) {
                continue;
            }

            $plainPassword = match ($account['email']) {
                'admin@zenit-mind.test' => $this->adminPassword,
                'formateur@zenit-mind.test' => $this->trainerPassword,
                'apprenant@zenit-mind.test' => $this->learnerPassword,
                default => $this->demoPassword,
            };

            $user = new User();
            $user->setEmail($account['email']);
            $user->setFirstName($account['firstName']);
            $user->setLastName($account['lastName']);
            $user->setRoles($account['roles']);
            $user->setIsActive(true);
            $user->setIsVerified(true);

            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $plainPassword)
            );

            $manager->persist($user);
        }

        $manager->flush();
    
    }
}