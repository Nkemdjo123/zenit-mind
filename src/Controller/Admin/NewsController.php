<?php

namespace App\Controller\Admin;

use App\Form\NewsImageType;
use App\Repository\NewsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class NewsController extends AbstractController
{
    #[Route(
        '/admin/actualites/{id}/image',
        name: 'app_admin_news_image',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function image(
        int $id,
        Request $request,
        NewsRepository $newsRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $article = $newsRepository->find($id);

        if ($article === null) {
            throw $this->createNotFoundException(
                'Actualité introuvable.'
            );
        }

        $form = $this->createForm(NewsImageType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’image de l’actualité a été enregistrée.'
            );

            return $this->redirectToRoute(
                'app_admin_news_image',
                ['id' => $article->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/news/image.html.twig', [
            'article' => $article,
            'imageForm' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }
}