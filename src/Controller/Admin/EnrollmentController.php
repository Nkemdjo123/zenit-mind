<?php

namespace App\Controller\Admin;

use App\Repository\CourseRepository;
use App\Repository\EnrollmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class EnrollmentController extends AbstractController
{
    #[Route(
        '/admin/inscriptions',
        name: 'app_admin_enrollment_index',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));

        $courses = $courseRepository->findAdminPage($page, 10);
        $pages = max(1, $courses->getPageCount());

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page de formations introuvable.'
            );
        }

        $courseIds = [];

        foreach ($courses as $course) {
            $courseIds[] = $course->getId();
        }

        return $this->render('admin/enrollment/index.html.twig', [
            'courses' => $courses,
            'counts' => $enrollmentRepository->countByCourseIds($courseIds),
            'total' => $courses->getTotalCount(),
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    #[Route(
        '/admin/inscriptions/formation/{id}',
        name: 'app_admin_enrollment_course',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function course(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
    ): Response {
        $course = $courseRepository->find($id);

        if ($course === null) {
            throw $this->createNotFoundException(
                'Formation introuvable.'
            );
        }

        $page = max(1, $request->query->getInt('page', 1));

        $enrollments = $enrollmentRepository->findAdminPage(
            $page,
            10,
            $course
        );

        $pages = max(1, $enrollments->getPageCount());

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page d’inscriptions introuvable.'
            );
        }

        return $this->render('admin/enrollment/course.html.twig', [
            'course' => $course,
            'enrollments' => $enrollments,
            'total' => $enrollments->getTotalCount(),
            'page' => $page,
            'pages' => $pages,
        ]);
    }
}