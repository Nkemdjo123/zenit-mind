<?php

namespace App\Controller\Trainer;

use App\Entity\User;
use App\Repository\CourseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TRAINER')]
final class CourseController extends AbstractController
{
    #[Route(
        '/formateur/formations',
        name: 'app_trainer_course_index',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException(
                'Votre compte ne permet pas d’accéder à cet espace.'
            );
        }

        $page = max(1, $request->query->getInt('page', 1));

        $courses = $courseRepository->findTrainerPage(
            $user,
            $page,
            10
        );

        $pages = $courses->getPageCount();

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page de formations introuvable.'
            );
        }

        return $this->render('trainer/course/index.html.twig', [
            'courses' => $courses,
            'total' => $courses->getTotalCount(),
            'page' => $page,
            'pages' => $pages,
        ]);
    }
}