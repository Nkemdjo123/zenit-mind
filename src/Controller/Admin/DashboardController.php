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

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route(
        '/admin/dashboard',
        name: 'app_admin_dashboard',
        methods: ['GET']
    )]
    public function index(
        CourseRepository $courseRepository,
        UserRepository $userRepository,
        NewsRepository $newsRepository,
        CommentRepository $commentRepository,
        CategoryRepository $categoryRepository,
        LevelRepository $levelRepository,
    ): Response {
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
        ]);
    }
}