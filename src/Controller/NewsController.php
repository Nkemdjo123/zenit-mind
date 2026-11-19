<?php

namespace App\Controller;

use App\Repository\NewsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NewsController extends AbstractController
{
    #[Route('/news', name: 'app_news', methods: ['GET'])]
    public function index(
        Request $request,
        NewsRepository $newsRepository,
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 6;

        $news = $newsRepository->findPublishedPage($page, $limit);
        $total = count($news);
        $pages = max(1, (int) ceil($total / $limit));

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page d’actualités introuvable.'
            );
        }

        return $this->render('news/index.html.twig', [
            'news' => $news,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    #[Route(
        '/news/{slug}',
        name: 'app_news_show',
        requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'],
        methods: ['GET']
    )]
    public function show(
        string $slug,
        NewsRepository $newsRepository,
    ): Response {
        $article = $newsRepository->findOneBy([
            'slug' => $slug,
            'isPublished' => true,
        ]);

        if ($article === null) {
            throw $this->createNotFoundException(
                'Actualité introuvable.'
            );
        }

        return $this->render('news/show.html.twig', [
            'article' => $article,
        ]);
    }
}