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
use App\Entity\News;
use App\Form\NewsType;
use App\Service\SlugGenerator;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[IsGranted('ROLE_ADMIN')]
final class NewsController extends AbstractController
{
    #[Route(
        '/admin/actualites',
        name: 'app_admin_news_index',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        NewsRepository $newsRepository,
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));

        $news = $newsRepository->findAdminPage($page, 10);
        $pages = $news->getPageCount();

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page d’actualités introuvable.'
            );
        }

        return $this->render('admin/news/index.html.twig', [
            'news' => $news,
            'total' => $news->getTotalCount(),
            'page' => $page,
            'pages' => $pages,
        ]);
    }
    #[Route(
        '/admin/actualites/nouvelle',
        name: 'app_admin_news_new',
        methods: ['GET', 'POST']
    )]
    public function new(
        Request $request,
        NewsRepository $newsRepository,
        EntityManagerInterface $entityManager,
        SlugGenerator $slugGenerator,
    ): Response {
        $article = new News();
        $form = $this->createForm(NewsType::class, $article);

        // Le slug doit être renseigné avant la validation du formulaire.
        if ($request->isMethod('POST')) {
            $submittedData = $request->request->all($form->getName());

            $name = is_string($submittedData['name'] ?? null)
                ? trim($submittedData['name'])
                : '';

            $baseSlug = $name !== ''
                ? $slugGenerator->generate($name)
                : 'actualite';

            $baseSlug = rtrim(substr($baseSlug, 0, 170), '-');
            $baseSlug = $baseSlug !== '' ? $baseSlug : 'actualite';

            $slug = $baseSlug;
            $suffix = 2;

            while ($newsRepository->findOneBy(['slug' => $slug]) !== null) {
                $slug = $baseSlug.'-'.$suffix;
                ++$suffix;
            }

            $article->setSlug($slug);
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($article);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’actualité a été créée. Vous pouvez maintenant ajouter son image.'
            );

            return $this->redirectToRoute(
                'app_admin_news_image',
                ['id' => $article->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/news/form.html.twig', [
            'newsForm' => $form->createView(),
            'isNew' => true,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/actualites/{id}/modifier',
        name: 'app_admin_news_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function edit(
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

        $form = $this->createForm(NewsType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $article->setUpdatedAt(new \DateTimeImmutable());

            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’actualité a été modifiée.'
            );

            return $this->redirectToRoute(
                'app_admin_news_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/news/form.html.twig', [
            'newsForm' => $form->createView(),
            'isNew' => false,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }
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
    #[Route(
        '/admin/actualites/{id}/publication',
        name: 'app_admin_news_publication',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function publication(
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

        if (!$this->isCsrfTokenValid(
            'news_publication_'.$article->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire a expiré. Veuillez recommencer.'
            );
        }

        $published = $request->request->getString('published');

        if (!in_array($published, ['0', '1'], true)) {
            throw new BadRequestHttpException(
                'Statut de publication invalide.'
            );
        }

        $article->setIsPublished($published === '1');
        $article->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $published === '1'
                ? 'L’actualité a été publiée.'
                : 'L’actualité a été masquée.'
        );

        return $this->redirectToRoute(
            'app_admin_news_index',
            [
                'page' => max(
                    1,
                    $request->request->getInt('page', 1)
                ),
            ],
            Response::HTTP_SEE_OTHER
        );
    }
}