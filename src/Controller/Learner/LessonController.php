<?php

namespace App\Controller\Learner;

use App\Entity\User;
use App\Repository\EnrollmentRepository;
use App\Repository\LessonRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class LessonController extends AbstractController
{
    #[Route(
        '/apprenant/lecons/{id}/document',
        name: 'app_learner_lesson_document',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function document(
        int $id,
        LessonRepository $lessonRepository,
        EnrollmentRepository $enrollmentRepository,
    ): BinaryFileResponse {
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

        $lesson = $lessonRepository->find($id);
        $course = $lesson?->getModule()?->getCourse();

        if (
            $lesson === null
            || $course === null
            || !$course->isPublished()
        ) {
            throw $this->createNotFoundException(
                'Leçon introuvable.'
            );
        }

        $enrollment = $enrollmentRepository->findOneBy([
            'learner' => $user,
            'course' => $course,
        ]);

        if ($enrollment === null) {
            throw $this->createAccessDeniedException(
                'Vous devez être inscrit à cette formation pour télécharger ses supports.'
            );
        }

        $documentName = $lesson->getDocumentName();

        if (
            $documentName === null
            || $documentName === ''
            || str_contains($documentName, '/')
            || str_contains($documentName, '\\')
            || str_contains($documentName, "\0")
        ) {
            throw $this->createNotFoundException(
                'Aucun document disponible pour cette leçon.'
            );
        }

        $directory = realpath(
            $this->getParameter('kernel.project_dir')
            .'/storage/lesson-documents'
        );

        $path = $directory !== false
            ? realpath($directory.DIRECTORY_SEPARATOR.$documentName)
            : false;

        if (
            $directory === false
            || $path === false
            || !str_starts_with($path, $directory.DIRECTORY_SEPARATOR)
            || !is_file($path)
            || !is_readable($path)
        ) {
            throw $this->createNotFoundException(
                'Le document PDF est introuvable.'
            );
        }

        $response = $this->file(
            $path,
            'lecon-'.$lesson->getId().'.pdf',
            ResponseHeaderBag::DISPOSITION_ATTACHMENT
        );

        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}