<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use App\Entity\User;
use App\Service\SlugGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

final class CourseFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private readonly SlugGenerator $slugGenerator,
    ) {
    }

    public function getDependencies(): array
    {
        return [
            CategoryFixtures::class,
            LevelFixtures::class,
            UserFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $catalogue = [
            'informatique' => [
                'Les bases de PHP',
                'Créer une application avec Symfony',
                'JavaScript pour débutants',
                'Concevoir une base de données MySQL',
                'Créer des interfaces avec HTML et CSS',
            ],
            'bureautique' => [
                'Bien débuter avec Excel',
                'Rédiger des documents avec Word',
                'Créer des présentations avec PowerPoint',
                'Organiser son travail avec Outlook',
                'Analyser des données avec Excel',
            ],
            'design' => [
                'Les fondamentaux du design graphique',
                'Créer des visuels avec Canva',
                'Retoucher des images avec Photoshop',
                'Dessiner des illustrations vectorielles',
                'Concevoir une interface avec Figma',
            ],
            'langues' => [
                'Anglais pour débutants',
                'Anglais professionnel',
                'Français : améliorer son expression écrite',
                'Néerlandais pour débutants',
                'Espagnol pour débutants',
            ],
            'comptabilite' => [
                'Introduction à la comptabilité',
                'Comprendre le bilan comptable',
                'Enregistrer les opérations courantes',
                'Comprendre les principes de la TVA',
                'Construire un budget prévisionnel',
            ],
        ];

        $courseRepository = $manager->getRepository(Course::class);
        $categoryRepository = $manager->getRepository(Category::class);

        $levels = $manager->getRepository(Level::class)->findBy(
            [],
            ['id' => 'ASC'],
        );

        $users = $manager->getRepository(User::class)->findBy(
            ['isActive' => true],
            ['id' => 'ASC'],
        );

        $trainers = array_values(array_filter(
            $users,
            static fn (User $user): bool =>
                in_array('ROLE_TRAINER', $user->getRoles(), true),
        ));

        if (count($trainers) < 5 || $levels === []) {
            throw new \RuntimeException(
                'Chargez les niveaux et au moins cinq formateurs actifs.'
            );
        }

        $categoryIndex = 0;

        foreach ($catalogue as $categorySlug => $titles) {
            $category = $categoryRepository->findOneBy([
                'slug' => $categorySlug,
            ]);

            if ($category === null) {
                throw new \RuntimeException(
                    'Catégorie introuvable : '.$categorySlug
                );
            }

            $trainer = $trainers[$categoryIndex];

            foreach ($titles as $index => $title) {
                $slug = $this->slugGenerator->generate($title);

                if ($courseRepository->findOneBy(['slug' => $slug]) !== null) {
                    continue;
                }

                $course = new Course();
                $course->setTitle($title);
                $course->setSlug($slug);
                $course->setDescription(sprintf(
                    'Cette formation intitulée « %s » appartient au domaine %s. '
                    .'Elle propose une progression guidée, des exemples pratiques '
                    .'et des exercices pour développer vos compétences.',
                    $title,
                    $category->getName(),
                ));
                $course->setPriceInCents(2990 + ($index * 1000));
                $course->setDurationMinutes(180 + ($index * 90));
                $course->setCategory($category);
                $course->setLevel($levels[$index % count($levels)]);
                $course->setTrainer($trainer);
                $course->setIsPublished(true);

                $manager->persist($course);
            }

            ++$categoryIndex;
        }

        $manager->flush();
    }
}