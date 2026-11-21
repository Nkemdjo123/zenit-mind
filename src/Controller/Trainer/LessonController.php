<?php

namespace App\Controller\Trainer;

use App\Entity\User;
use App\Repository\ModuleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Lesson;
use App\Form\LessonType;
use App\Repository\LessonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

#[IsGranted('ROLE_TRAINER')]
final class LessonController extends AbstractController
{
    #[Route(
        '/formateur/modules/{id}/lecons',
        name: 'app_trainer_lesson_index',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function index(
        int $id,
        ModuleRepository $moduleRepository,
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

        $module = $moduleRepository->find($id);
        $course = $module?->getCourse();

        if (
            $module === null
            || $course === null
            || $course->getTrainer()?->getId() !== $user->getId()
        ) {
            throw $this->createNotFoundException(
                'Module introuvable dans votre espace.'
            );
        }

        return $this->render('trainer/lesson/index.html.twig', [
            'module' => $module,
            'course' => $course,
            'lessons' => $module->getLessons(),
        ]);
    }
    #[Route(
        '/formateur/modules/{id}/lecons/nouvelle',
        name: 'app_trainer_lesson_new',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function new(
        int $id,
        Request $request,
        ModuleRepository $moduleRepository,
        LessonRepository $lessonRepository,
        EntityManagerInterface $entityManager,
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

        $module = $moduleRepository->find($id);
        $course = $module?->getCourse();

        if (
            $module === null
            || $course === null
            || $course->getTrainer()?->getId() !== $user->getId()
        ) {
            throw $this->createNotFoundException(
                'Module introuvable dans votre espace.'
            );
        }

        $lastLesson = $lessonRepository->findOneBy(
            ['module' => $module],
            ['position' => 'DESC', 'id' => 'DESC']
        );

        $lesson = new Lesson();
        $lesson->setModule($module);
        $lesson->setPosition(
            $lastLesson !== null
                ? $lastLesson->getPosition() + 1
                : 1
        );

        $form = $this->createForm(LessonType::class, $lesson);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($lesson);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'La leçon a été ajoutée au module.'
            );

            return $this->redirectToRoute(
                'app_trainer_lesson_index',
                ['id' => $module->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('trainer/lesson/form.html.twig', [
            'module' => $module,
            'course' => $course,
            'lessonForm' => $form->createView(),
            'isNew' => true,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/formateur/lecons/{id}/document',
        name: 'app_trainer_lesson_document',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function document(
        int $id,
        LessonRepository $lessonRepository,
    ): BinaryFileResponse {
        $this->denyAccessUnlessGranted('ROLE_TRAINER');

        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException();
        }

        $lesson = $lessonRepository->find($id);
        $course = $lesson?->getModule()?->getCourse();

        if (
            $lesson === null
            || $course === null
            || $course->getTrainer()?->getId() !== $user->getId()
        ) {
            throw $this->createNotFoundException(
                'Leçon introuvable dans votre espace.'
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

    #[Route(
        '/formateur/lecons/{id}/modifier',
        name: 'app_trainer_lesson_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function edit(
        int $id,
        Request $request,
        LessonRepository $lessonRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_TRAINER');

        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException();
        }

        $lesson = $lessonRepository->find($id);
        $module = $lesson?->getModule();
        $course = $module?->getCourse();

        if (
            $lesson === null
            || $module === null
            || $course === null
            || $course->getTrainer()?->getId() !== $user->getId()
        ) {
            throw $this->createNotFoundException(
                'Leçon introuvable dans votre espace.'
            );
        }

        $form = $this->createForm(LessonType::class, $lesson);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $lesson->setUpdatedAt(new \DateTimeImmutable());

            $entityManager->flush();

            $this->addFlash(
                'success',
                'La leçon a été mise à jour.'
            );

            return $this->redirectToRoute(
                'app_trainer_lesson_index',
                ['id' => $module->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('trainer/lesson/form.html.twig', [
            'module' => $module,
            'course' => $course,
            'lesson' => $lesson,
            'lessonForm' => $form->createView(),
            'isNew' => false,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/formateur/lecons/{id}/supprimer',
        name: 'app_trainer_lesson_delete',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function delete(
        int $id,
        Request $request,
        LessonRepository $lessonRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_TRAINER');

        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException();
        }

        $lesson = $lessonRepository->find($id);
        $module = $lesson?->getModule();
        $course = $module?->getCourse();

        if (
            $lesson === null
            || $module === null
            || $course === null
            || $course->getTrainer()?->getId() !== $user->getId()
        ) {
            throw $this->createNotFoundException(
                'Leçon introuvable dans votre espace.'
            );
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'lesson_delete_'.$lesson->getId(),
                $request->request->getString('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Le formulaire a expiré. Rechargez la page.'
                );
            }

            $moduleId = $module->getId();

            $entityManager->remove($lesson);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'La leçon a été supprimée.'
            );

            return $this->redirectToRoute(
                'app_trainer_lesson_index',
                ['id' => $moduleId],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('trainer/lesson/delete.html.twig', [
            'lesson' => $lesson,
            'module' => $module,
            'course' => $course,
        ]);
    }
}