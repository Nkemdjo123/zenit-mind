<?php

namespace App\Controller\Admin;

use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Category;
use App\Form\CategoryType;
use App\Service\SlugGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

#[IsGranted('ROLE_ADMIN')]
final class CategoryController extends AbstractController
{
    #[Route(
        '/admin/categories',
        name: 'app_admin_category_index',
        methods: ['GET']
    )]
    public function index(
        CategoryRepository $categoryRepository,
    ): Response {
        return $this->render('admin/category/index.html.twig', [
            'categories' => $categoryRepository->findAdminRows(),
        ]);
    }

   #[Route(
        '/admin/categories/nouvelle',
        name: 'app_admin_category_new',
        methods: ['GET', 'POST']
    )]
    public function new(
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
        SlugGenerator $slugGenerator,
    ): Response {
        $category = new Category();

        $form = $this->createForm(CategoryType::class, $category);

        if ($request->isMethod('POST')) {
            $submittedData = $request->request->all($form->getName());

            $name = is_string($submittedData['name'] ?? null)
                ? $submittedData['name']
                : '';

            $baseSlug = rtrim(
                substr($slugGenerator->generate($name), 0, 170),
                '-'
            );

            $baseSlug = $baseSlug !== '' ? $baseSlug : 'categorie';
            $slug = $baseSlug;
            $suffix = 2;

            while ($categoryRepository->findOneBy(['slug' => $slug]) !== null) {
                $slug = $baseSlug.'-'.$suffix;
                ++$suffix;
            }

            $category->setSlug($slug);
        }

        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été créée.');

            return $this->redirectToRoute(
                'app_admin_category_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/category/form.html.twig', [
            'categoryForm' => $form->createView(),
            'isNew' => true,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/categories/{id}/modifier',
        name: 'app_admin_category_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function edit(
        int $id,
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $category = $categoryRepository->find($id);

        if ($category === null) {
            throw $this->createNotFoundException(
                'Catégorie introuvable.'
            );
        }

        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été modifiée.');

            return $this->redirectToRoute(
                'app_admin_category_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/category/form.html.twig', [
            'categoryForm' => $form->createView(),
            'isNew' => false,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/categories/{id}/supprimer',
        name: 'app_admin_category_delete',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function delete(
        int $id,
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $category = $categoryRepository->find($id);

        if ($category === null) {
            throw $this->createNotFoundException('Catégorie introuvable.');
        }

        $hasCourses = !$category->getCourses()->isEmpty();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'category_delete_'.$category->getId(),
                $request->request->getString('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Le formulaire a expiré. Veuillez recommencer.'
                );
            }

            if ($hasCourses) {
                $this->addFlash(
                    'error',
                    'Cette catégorie contient des formations et ne peut pas être supprimée.'
                );

                return $this->redirectToRoute(
                    'app_admin_category_index',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }

            $entityManager->remove($category);
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été supprimée.');

            return $this->redirectToRoute(
                'app_admin_category_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/category/delete.html.twig', [
            'category' => $category,
            'hasCourses' => $hasCourses,
        ]);
    }
}