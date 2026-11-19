<?php

namespace App\Twig;

use App\Entity\News;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class NewsImageExtension extends AbstractExtension
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('demo_news_image', [$this, 'getImage']),
        ];
    }

    public function getImage(News $news): ?string
    {
        $slug = $news->getSlug();

        if (
            $slug === null
            || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) !== 1
        ) {
            return null;
        }

        $path = 'images/news/'.$slug.'.jpg';

        return is_file($this->projectDir.'/assets/'.$path)
            ? $path
            : null;
    }
}