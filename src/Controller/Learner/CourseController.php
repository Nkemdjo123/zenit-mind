<?php

namespace App\Controller\Learner;

use App\Entity\User;
use App\Repository\EnrollmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\CourseRepository;

#[IsGranted('ROLE_USER')]
final class CourseController extends AbstractController
{
    #[Route(
        '/apprenant/formations',
        name: 'app_learner_course_index',
        methods: ['GET']
    )]
    public function index(
        EnrollmentRepository $enrollmentRepository,
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException(
                'Votre compte doit être actif et vérifié.'
            );
        }

        return $this->render('learner/course/index.html.twig', [
            'enrollments' => $enrollmentRepository->findForLearner($user),
        ]);
    }

    #[Route(
        '/apprenant/formations/{id}',
        name: 'app_learner_course_show',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function show(
        int $id,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException(
                'Votre compte doit être actif et vérifié.'
            );
        }

        $course = $courseRepository->findOneBy([
            'id' => $id,
            'isPublished' => true,
        ]);

        if ($course === null) {
            throw $this->createNotFoundException(
                'Formation introuvable.'
            );
        }

        $enrollment = $enrollmentRepository->findOneBy([
            'learner' => $user,
            'course' => $course,
        ]);

        if ($enrollment === null) {
            throw $this->createAccessDeniedException(
                'Vous devez être inscrit à cette formation pour consulter ses leçons.'
            );
        }

        $response = $this->render('learner/course/show.html.twig', [
            'course' => $course,
            'modules' => $course->getModules(),
            'enrollment' => $enrollment,
        ]);

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}