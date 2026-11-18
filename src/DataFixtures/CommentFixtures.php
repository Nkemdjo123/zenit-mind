<?php

namespace App\DataFixtures;

use App\Entity\Comment;
use App\Entity\Course;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

final class CommentFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [CourseFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $faker->seed(2027);

        $users = $manager->getRepository(User::class)->findBy(
            ['isActive' => true, 'isVerified' => true],
            ['id' => 'ASC'],
        );

        $learners = array_values(array_filter(
            $users,
            static fn (User $user): bool =>
                str_ends_with($user->getEmail() ?? '', '@zenit-mind.test')
                && !in_array('ROLE_ADMIN', $user->getRoles(), true)
                && !in_array('ROLE_TRAINER', $user->getRoles(), true),
        ));

        if (count($learners) < 5) {
            throw new \RuntimeException(
                'Au moins cinq apprenants de démonstration sont nécessaires.'
            );
        }

        $courses = $manager->getRepository(Course::class)->findBy(
            ['isPublished' => true],
            ['id' => 'ASC'],
        );

        $reviews = [
            [
                'rating' => 2,
                'content' => 'Des notions intéressantes, mais davantage d’exemples auraient facilité ma compréhension.',
            ],
            [
                'rating' => 3,
                'content' => 'Une introduction utile. Certains passages mériteraient des explications supplémentaires.',
            ],
            [
                'rating' => 4,
                'content' => 'Formation claire et bien organisée. Les exemples permettent de progresser.',
            ],
            [
                'rating' => 4,
                'content' => 'Un contenu intéressant et accessible. J’ai apprécié la progression proposée.',
            ],
            [
                'rating' => 5,
                'content' => 'Très bonne formation ! Les explications sont précises et faciles à suivre.',
            ],
        ];

        $repository = $manager->getRepository(Comment::class);

        foreach ($courses as $courseIndex => $course) {
            for ($index = 0; $index < 5; ++$index) {
                $author = $learners[
                    ($courseIndex + $index) % count($learners)
                ];

                $review = $faker->randomElement($reviews);

                if ($repository->findOneBy([
                    'author' => $author,
                    'course' => $course,
                ]) !== null) {
                    continue;
                }

                $comment = new Comment();
                $comment->setAuthor($author);
                $comment->setCourse($course);
                $comment->setFullDescription($review['content']);
                $comment->setSmallDescription('Mon avis sur cette formation');
                $comment->setRating($review['rating']);
                $comment->setIsVisible(true);

                $manager->persist($comment);
            }
        }

        $manager->flush();
    }
}