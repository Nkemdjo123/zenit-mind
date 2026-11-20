<?php

namespace App\Controller\Admin;

use App\Entity\Level;
use App\Form\LevelType;
use App\Repository\LevelRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class LevelController extends AbstractController
{
    #[Route(
        '/admin/niveaux',
        name: 'app_admin_level_index',
        methods: ['GET']
    )]
    public function index(LevelRepository $levelRepository): Response
    {
        return $this->render('admin/level/index.html.twig', [
            'levels' => $levelRepository->findAdminRows(),
        ]);
    }

    #[Route(
        '/admin/niveaux/nouveau',
        name: 'app_admin_level_new',
        methods: ['GET', 'POST']
    )]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $level = new Level();

        $form = $this->createForm(LevelType::class, $level);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($level);
            $entityManager->flush();

            $this->addFlash('success', 'Le niveau a été créé.');

            return $this->redirectToRoute(
                'app_admin_level_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/level/form.html.twig', [
            'levelForm' => $form->createView(),
            'isNew' => true,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/niveaux/{id}/modifier',
        name: 'app_admin_level_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function edit(
        int $id,
        Request $request,
        LevelRepository $levelRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $level = $levelRepository->find($id);

        if ($level === null) {
            throw $this->createNotFoundException('Niveau introuvable.');
        }

        $form = $this->createForm(LevelType::class, $level);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Le niveau a été modifié.');

            return $this->redirectToRoute(
                'app_admin_level_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/level/form.html.twig', [
            'levelForm' => $form->createView(),
            'isNew' => false,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/niveaux/{id}/supprimer',
        name: 'app_admin_level_delete',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function delete(
        int $id,
        Request $request,
        LevelRepository $levelRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $level = $levelRepository->find($id);

        if ($level === null) {
            throw $this->createNotFoundException('Niveau introuvable.');
        }

        $hasCourses = !$level->getCourses()->isEmpty();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'level_delete_'.$level->getId(),
                $request->request->getString('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Le formulaire a expiré. Veuillez recommencer.'
                );
            }

            if ($hasCourses) {
                $this->addFlash(
                    'error',
                    'Ce niveau est utilisé par des formations et ne peut pas être supprimé.'
                );

                return $this->redirectToRoute(
                    'app_admin_level_index',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }

            $entityManager->remove($level);
            $entityManager->flush();

            $this->addFlash('success', 'Le niveau a été supprimé.');

            return $this->redirectToRoute(
                'app_admin_level_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/level/delete.html.twig', [
            'level' => $level,
            'hasCourses' => $hasCourses,
        ]);
    }
}