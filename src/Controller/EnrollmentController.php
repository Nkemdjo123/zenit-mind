<?php

namespace App\Controller;

use App\Entity\Enrollment;
use App\Entity\User;
use App\Repository\CourseRepository;
use App\Repository\EnrollmentRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class EnrollmentController extends AbstractController
{
    #[Route(
        '/formations/{id}/inscription',
        name: 'app_enrollment_create',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function create(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException(
                'Un compte actif et vérifié est nécessaire pour vous inscrire.'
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

        if (!$this->isCsrfTokenValid(
            'enrollment_create_'.$course->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire a expiré. Rechargez la page.'
            );
        }

        $existingEnrollment = $enrollmentRepository->findOneBy([
            'learner' => $user,
            'course' => $course,
        ]);

        if ($existingEnrollment !== null) {
            $this->addFlash(
                'success',
                'Vous êtes déjà inscrit à cette formation.'
            );

            return $this->redirectToRoute(
                'app_course_show',
                ['slug' => $course->getSlug()],
                Response::HTTP_SEE_OTHER
            );
        }

        $enrollment = new Enrollment();
        $enrollment->setLearner($user);
        $enrollment->setCourse($course);

        try {
            $entityManager->persist($enrollment);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Votre inscription à la formation a été enregistrée.'
            );
        } catch (UniqueConstraintViolationException) {
            $this->addFlash(
                'success',
                'Vous êtes déjà inscrit à cette formation.'
            );
        }

        return $this->redirectToRoute(
            'app_course_show',
            ['slug' => $course->getSlug()],
            Response::HTTP_SEE_OTHER
        );
    }
}