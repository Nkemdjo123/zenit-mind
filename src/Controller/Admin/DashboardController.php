<?php

namespace App\Controller\Admin;

use App\Repository\CategoryRepository;
use App\Repository\CommentRepository;
use App\Repository\CourseRepository;
use App\Repository\LevelRepository;
use App\Repository\NewsRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route(
        '/admin/dashboard',
        name: 'app_admin_dashboard',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        UserRepository $userRepository,
        NewsRepository $newsRepository,
        CommentRepository $commentRepository,
        CategoryRepository $categoryRepository,
        LevelRepository $levelRepository,
    ): Response {
        $activityPage = max(1, $request->query->getInt('activite', 1));

        $recentActivity = $userRepository->findRecentlyActivePage(
            (new \DateTimeImmutable())->modify('-5 minutes'),
            $activityPage,
            10
        );

        if ($activityPage > $recentActivity['pages']) {
            throw $this->createNotFoundException(
                'Page d’activité introuvable.'
            );
        }
        return $this->render('admin/dashboard/index.html.twig', [
            'courseCount' => $courseRepository->count([]),
            'publishedCourseCount' => $courseRepository->count([
                'isPublished' => true,
            ]),
            'userCount' => $userRepository->count([]),
            'activeUserCount' => $userRepository->count([
                'isActive' => true,
            ]),
            'newsCount' => $newsRepository->count([]),
            'publishedNewsCount' => $newsRepository->count([
                'isPublished' => true,
            ]),
            'commentCount' => $commentRepository->count([]),
            'hiddenCommentCount' => $commentRepository->count([
                'isVisible' => false,
            ]),
            'categoryCount' => $categoryRepository->count([]),
            'levelCount' => $levelRepository->count([]),

            'recentlyActiveUsers' => $recentActivity['users'],
            'recentlyActiveCount' => $recentActivity['total'],
            'activityPage' => $activityPage,
            'activityPages' => $recentActivity['pages'],
        ]);
    }
}