<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Service\SlugGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class CategoryFixtures extends Fixture
{
    public function __construct(
        private readonly SlugGenerator $slugGenerator,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $names = [
            'Informatique',
            'Bureautique',
            'Design',
            'Langues',
            'Comptabilité',
        ];

        $repository = $manager->getRepository(Category::class);

        foreach ($names as $name) {
            $slug = $this->slugGenerator->generate($name);

            if ($repository->findOneBy(['slug' => $slug]) !== null) {
                continue;
            }

            $category = new Category();
            $category->setName($name);
            $category->setSlug($slug);

            $manager->persist($category);
        }

        $manager->flush();
    }
}