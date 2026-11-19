<?php

namespace App\Twig;

use App\Entity\Course;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use App\Entity\User;

final class DemoImageExtension extends AbstractExtension
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('demo_course_image', [$this, 'getCourseImage']),
            new TwigFunction('demo_user_avatar', [$this, 'getUserAvatar']),
        ];
    }

    public function getCourseImage(Course $course): ?string
    {
        $categorySlug = $course->getCategory()?->getSlug();
        $courseSlug = $course->getSlug();

        foreach ([$categorySlug, $courseSlug] as $slug) {
            if (
                $slug === null
                || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) !== 1
            ) {
                return null;
            }
        }

        $path = sprintf(
            'images/courses/formations/%s/%s.jpg',
            $categorySlug,
            $courseSlug,
        );

        return is_file($this->projectDir.'/assets/'.$path)
            ? $path
            : null;
    }


    public function getUserAvatar(User $user): ?string
    {
        $email = strtolower(trim((string) $user->getEmail()));

        if (!str_ends_with($email, '@zenit-mind.test')) {
            return null;
        }

        $hash = substr(hash('sha256', $email), 0, 8);
        $number = (hexdec($hash) % 20) + 1;

        $path = sprintf('images/avatars/portrait-%02d.jpg', $number);

        return is_file($this->projectDir.'/assets/'.$path)
            ? $path
            : null;
    }
}