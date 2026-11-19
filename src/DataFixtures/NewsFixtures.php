<?php

namespace App\DataFixtures;

use App\Entity\News;
use App\Service\SlugGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class NewsFixtures extends Fixture
{
    public function __construct(
        private readonly SlugGenerator $slugGenerator,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $articles = [
            [
                'name' => 'Bienvenue sur Zenit Mind',
                'content' => "Bienvenue sur notre plateforme de formation.\n\n"
                    ."Découvrez cinq domaines : informatique, bureautique, "
                    ."design, langues et comptabilité.\n\n"
                    ."Consultez le catalogue pour choisir une formation "
                    ."adaptée à votre niveau.",
            ],
            [
                'name' => 'Apprendre PHP par la pratique',
                'content' => "PHP permet de développer des applications web côté serveur.\n\n"
                    ."Notre parcours aborde les variables, les conditions, "
                    ."les fonctions et la programmation orientée objet.\n\n"
                    ."Des exercices permettent de mettre les notions en pratique.",
            ],
            [
                'name' => 'Découvrez le développement avec Symfony',
                'content' => "Découvrez comment organiser une application avec Symfony.\n\n"
                    ."Le parcours présente les contrôleurs, les templates Twig, "
                    ."les formulaires et la gestion des données avec Doctrine.",
            ],
            [
                'name' => 'Développez vos compétences sur Excel',
                'content' => "Apprenez à organiser et analyser vos données avec Excel.\n\n"
                    ."Découvrez les formules, les tableaux et les graphiques "
                    ."à travers des exercices concrets.",
            ],
            [
                'name' => 'Faites vos premiers pas en design',
                'content' => "Explorez les bases de la création graphique.\n\n"
                    ."Couleurs, typographie et composition vous aideront "
                    ."à créer des visuels lisibles et cohérents.",
            ],
            [
                'name' => 'Progressez en langues',
                'content' => "Développez vos compétences linguistiques progressivement.\n\n"
                    ."Nos formations proposent des situations pratiques "
                    ."pour travailler la compréhension et l’expression.",
            ],
            [
                'name' => 'Comprendre les bases de la comptabilité',
                'content' => "Découvrez les notions essentielles de la comptabilité.\n\n"
                    ."Apprenez à reconnaître les opérations courantes "
                    ."et à comprendre le rôle du bilan comptable.",
            ],
            [
                'name' => 'Bien organiser son apprentissage',
                'content' => "Une progression régulière facilite l’apprentissage.\n\n"
                    ."Définissez un objectif, réservez des créneaux de travail "
                    ."et prenez le temps de refaire les exercices.",
            ],
            [
                'name' => 'Les programmes PDF des formations',
                'content' => "Certaines formations proposent un programme PDF.\n\n"
                    ."Lorsqu’il est disponible, vous pouvez le télécharger "
                    ."depuis l’onglet Détail de la formation.",
            ],
            [
                'name' => 'Préparation de nos prochaines actualités',
                'content' => "Cette actualité est un brouillon de démonstration.\n\n"
                    ."Elle ne doit pas apparaître dans les pages publiques.",
                'published' => false,
            ],
        ];

        $repository = $manager->getRepository(News::class);
        $referenceDate = new \DateTimeImmutable('today');

        foreach ($articles as $index => $article) {
            $slug = $this->slugGenerator->generate($article['name']);

            if ($repository->findOneBy(['slug' => $slug]) !== null) {
                continue;
            }

            $news = new News();
            $news->setName($article['name']);
            $news->setSlug($slug);
            $news->setContent($article['content']);
            $news->setIsPublished($article['published'] ?? true);
            $news->setCreatedAt(
                $referenceDate->modify(sprintf('-%d days', $index))
            );

            $manager->persist($news);
        }

        $manager->flush();
    }
}