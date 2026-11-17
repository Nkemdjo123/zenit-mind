<?php

namespace App\Service;

use Symfony\Component\String\Slugger\SluggerInterface;

final class SlugGenerator
{
    public function __construct(
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function generate(string $text): string
    {
        $slug = $this->slugger
            ->slug(trim($text), '-', 'fr')
            ->lower()
            ->toString();

        $slug = rtrim(substr($slug, 0, 191), '-');

        if ($slug === '') {
            throw new \InvalidArgumentException(
                'Le texte doit permettre de générer un slug non vide.'
            );
        }

        return $slug;
    }
}