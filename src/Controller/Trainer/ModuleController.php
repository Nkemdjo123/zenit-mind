<?php

namespace App\Controller\Trainer;

use App\Entity\User;
use App\Repository\CourseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Module;
use App\Form\ModuleType;
use App\Repository\ModuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

#[IsGranted('ROLE_TRAINER')]
final class ModuleController extends AbstractController
{
    #[Route(
        '/formateur/formations/{id}/modules',
        name: 'app_trainer_module_index',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function index(
        int $id,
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

        $course = $courseRepository->findOneBy([
            'id' => $id,
            'trainer' => $user,
        ]);

        if ($course === null) {
            throw $this->createNotFoundException(
                'Formation introuvable dans votre espace.'
            );
        }

        return $this->render('trainer/module/index.html.twig', [
            'course' => $course,
            'modules' => $course->getModules(),
        ]);
    }

    #[Route(
        '/formateur/formations/{id}/modules/nouveau',
        name: 'app_trainer_module_new',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function new(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        ModuleRepository $moduleRepository,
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

        $course = $courseRepository->findOneBy([
            'id' => $id,
            'trainer' => $user,
        ]);

        if ($course === null) {
            throw $this->createNotFoundException(
                'Formation introuvable dans votre espace.'
            );
        }

        $lastModule = $moduleRepository->findOneBy(
            ['course' => $course],
            ['position' => 'DESC', 'id' => 'DESC']
        );

        $module = new Module();
        $module->setCourse($course);
        $module->setPosition(
            $lastModule !== null
                ? $lastModule->getPosition() + 1
                : 1
        );

        $form = $this->createForm(ModuleType::class, $module);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($module);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le module a été ajouté à votre formation.'
            );

            return $this->redirectToRoute(
                'app_trainer_module_index',
                ['id' => $course->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('trainer/module/form.html.twig', [
            'course' => $course,
            'moduleForm' => $form->createView(),
            'isNew' => true,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }
    #[Route(
        '/formateur/modules/{id}/modifier',
        name: 'app_trainer_module_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function edit(
        int $id,
        Request $request,
        ModuleRepository $moduleRepository,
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

        if ($module === null) {
            throw $this->createNotFoundException(
                'Module introuvable.'
            );
        }

        $course = $module->getCourse();

        if (
            $course === null
            || $course->getTrainer()?->getId() !== $user->getId()
        ) {
            throw $this->createNotFoundException(
                'Module introuvable dans votre espace.'
            );
        }

        $form = $this->createForm(ModuleType::class, $module);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le module a été modifié.'
            );

            return $this->redirectToRoute(
                'app_trainer_module_index',
                ['id' => $course->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('trainer/module/form.html.twig', [
            'course' => $course,
            'moduleForm' => $form->createView(),
            'isNew' => false,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/formateur/modules/{id}/supprimer',
        name: 'app_trainer_module_delete',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function delete(
        int $id,
        Request $request,
        ModuleRepository $moduleRepository,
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

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'module_delete_'.$module->getId(),
                $request->request->getString('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Le formulaire a expiré. Rechargez la page.'
                );
            }

            if (!$module->getLessons()->isEmpty()) {
                $this->addFlash(
                    'error',
                    'Ce module contient des leçons et ne peut pas être supprimé.'
                );

                return $this->redirectToRoute(
                    'app_trainer_module_delete',
                    ['id' => $module->getId()],
                    Response::HTTP_SEE_OTHER
                );
            }

            $courseId = $course->getId();

            $entityManager->remove($module);
            $entityManager->flush();

            $this->addFlash('success', 'Le module a été supprimé.');

            return $this->redirectToRoute(
                'app_trainer_module_index',
                ['id' => $courseId],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('trainer/module/delete.html.twig', [
            'module' => $module,
            'course' => $course,
        ]);
    }
}
