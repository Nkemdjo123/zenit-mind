<?php

namespace App\Controller;

use App\Repository\CourseRepository;
use App\Repository\NewsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        CourseRepository $courseRepository,
        NewsRepository $newsRepository,
    ): Response {
        return $this->render('home/index.html.twig', [
            'courses' => $courseRepository->findLatestPublished(),
            'latestNews' => $newsRepository->findLatestPublished(4),
        ]);
    }
}