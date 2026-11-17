<?php

namespace App\DataFixtures;

use App\Entity\Level;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class LevelFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $levels = [
            'Débutant' => 'Aucune connaissance préalable nécessaire.',
            'Intermédiaire' => 'Maîtriser les notions de base du domaine abordé.',
            'Avancé' => 'Posséder une expérience pratique et maîtriser les notions intermédiaires du domaine.',
        ];

        $repository = $manager->getRepository(Level::class);

        foreach ($levels as $name => $prerequisite) {
            if ($repository->findOneBy(['name' => $name]) !== null) {
                continue;
            }

            $level = new Level();
            $level->setName($name);
            $level->setPrerequisite($prerequisite);

            $manager->persist($level);
        }

        $manager->flush();
    }
}