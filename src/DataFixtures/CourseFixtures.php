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
        $trainer = $manager->getRepository(User::class)->findOneBy([
            'email' => 'formateur@zenit-mind.test',
        ]);

        $level = $manager->getRepository(Level::class)->findOneBy([
            'name' => 'Débutant',
        ]);

        if ($trainer === null || $level === null) {
            throw new \RuntimeException(
                'Le formateur de démonstration et le niveau Débutant sont nécessaires.'
            );
        }

        $courses = [
            [
                'title' => 'Les bases de PHP',
                'category' => 'informatique',
                'description' => 'Découvrez les variables, les conditions, les boucles et les fonctions pour écrire vos premiers programmes PHP.',
                'price' => 4990,
                'duration' => 360,
            ],
            [
                'title' => 'Bien débuter avec Excel',
                'category' => 'bureautique',
                'description' => 'Apprenez à organiser un tableau, utiliser les formules de base et présenter vos données.',
                'price' => 3990,
                'duration' => 240,
            ],
            [
                'title' => 'Les fondamentaux du design graphique',
                'category' => 'design',
                'description' => 'Découvrez les couleurs, la typographie et la composition pour créer vos premiers visuels.',
                'price' => 5990,
                'duration' => 300,
            ],
            [
                'title' => 'Anglais pour débutants',
                'category' => 'langues',
                'description' => 'Apprenez à vous présenter, poser des questions simples et utiliser le vocabulaire du quotidien.',
                'price' => 4490,
                'duration' => 480,
            ],
            [
                'title' => 'Introduction à la comptabilité',
                'category' => 'comptabilite',
                'description' => 'Comprenez les notions de débit, crédit, bilan et compte de résultat à travers des exemples simples.',
                'price' => 5490,
                'duration' => 360,
            ],
        ];

        $courseRepository = $manager->getRepository(Course::class);
        $categoryRepository = $manager->getRepository(Category::class);

        foreach ($courses as $data) {
            $slug = $this->slugGenerator->generate($data['title']);

            if ($courseRepository->findOneBy(['slug' => $slug]) !== null) {
                continue;
            }

            $category = $categoryRepository->findOneBy([
                'slug' => $data['category'],
            ]);

            if ($category === null) {
                throw new \RuntimeException(
                    'Catégorie introuvable : '.$data['category']
                );
            }

            $course = new Course();
            $course->setTitle($data['title']);
            $course->setSlug($slug);
            $course->setDescription($data['description']);
            $course->setPriceInCents($data['price']);
            $course->setDurationMinutes($data['duration']);
            $course->setCategory($category);
            $course->setLevel($level);
            $course->setTrainer($trainer);
            $course->setIsPublished(true);

            $manager->persist($course);
        }

        $manager->flush();
    }
}