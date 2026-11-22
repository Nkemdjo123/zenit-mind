<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\CourseRepository;
use App\Repository\CommentRepository;
use App\Repository\EnrollmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Comment;
use App\Entity\User;
use App\Form\CommentType;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;


final class CourseController extends AbstractController
{
    #[Route('/formations', name: 'app_course_index', methods: ['GET'])]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        CategoryRepository $categoryRepository,
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));
        $categorySlug = $request->query->getString('categorie', '');
        $category = null;

        if ($categorySlug !== '') {
            $category = $categoryRepository->findOneBy([
                'slug' => $categorySlug,
            ]);

            if ($category === null) {
                throw $this->createNotFoundException('Catégorie introuvable.');
            }
        }

        $courses = $courseRepository->findPublishedPage($page, 9, $category);
        $total = $courses->getTotalCount();
        $pages = $courses->getPageCount();

        if ($page > $pages) {
            throw $this->createNotFoundException('Page introuvable.');
        }

        return $this->render('course/index.html.twig', [
            'courses' => $courses,
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
            'selectedCategory' => $category,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    #[Route(
        '/formations/{slug}',
        name: 'app_course_show',
        requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'],
        methods: ['GET', 'POST'],
    )]
    public function show(
        string $slug,
        Request $request,
        CourseRepository $courseRepository,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager,
         EnrollmentRepository $enrollmentRepository,
    ): Response {
        $course = $courseRepository->findOneBy([
            'slug' => $slug,
            'isPublished' => true,
        ]);

        if ($course === null) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        $user = $this->getUser();
        $enrollment = $user instanceof User
        ? $enrollmentRepository->findOneBy([
            'learner' => $user,
            'course' => $course,
        ])
        : null;
        $existingComment = null;
        $form = null;

        if ($request->isMethod('POST')) {
            $this->denyAccessUnlessGranted('ROLE_USER');
        }

        if ($user instanceof User) {
            $existingComment = $commentRepository->findOneBy([
                'author' => $user,
                'course' => $course,
            ]);

            if ($request->isMethod('POST') && $existingComment !== null) {
                $this->addFlash('warning', 'Vous avez déjà donné votre avis.');

                return $this->redirectToRoute('app_course_show', [
                    'slug' => $slug,
                    'avis' => 1,
                    '_fragment' => 'commentaires',
                ], Response::HTTP_SEE_OTHER);
            }

            if ($existingComment === null && $user->isActive() && $user->isVerified()) {
                $comment = new Comment();
                $comment->setAuthor($user);
                $comment->setCourse($course);
                $comment->setIsVisible(true);

                $form = $this->createForm(CommentType::class, $comment);
                $form->handleRequest($request);

                if ($form->isSubmitted() && $form->isValid()) {
                    try {
                        $entityManager->persist($comment);
                        $entityManager->flush();

                        $this->addFlash('success', 'Votre avis a été publié.');
                    } catch (UniqueConstraintViolationException) {
                        $this->addFlash('warning', 'Vous avez déjà donné votre avis.');
                    }

                    return $this->redirectToRoute('app_course_show', [
                        'slug' => $slug,
                        'avis' => 1,
                        '_fragment' => 'commentaires',
                    ], Response::HTTP_SEE_OTHER);
                }
            } elseif ($request->isMethod('POST')) {
                throw $this->createAccessDeniedException(
                    'Votre compte ne permet pas de publier un avis.'
                );
            }
        }

        $commentPage = max(1, $request->query->getInt('avis', 1));
        $comments = $commentRepository->findVisiblePage($course, $commentPage);
        $commentCount = $comments->getTotalCount();
        $commentPages = $comments->getPageCount();

        if ($commentPage > $commentPages) {
            throw $this->createNotFoundException('Page de commentaires introuvable.');
        }

        $response = new Response();

        if ($form !== null && $form->isSubmitted()) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->render('course/show.html.twig', [
            'course' => $course,
            'comments' => $comments,
            'commentCount' => $commentCount,
            'commentPage' => $commentPage,
            'commentPages' => $commentPages,
            'averageRating' => $commentRepository->getVisibleAverage($course),
            'commentForm' => $form?->createView(),
            'existingComment' => $existingComment,
            'enrollment' => $enrollment,
        ], $response);
    }
}
