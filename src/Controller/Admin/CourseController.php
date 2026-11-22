<?php

namespace App\Controller\Admin;

use App\Form\CourseImageType;
use App\Repository\CourseRepository;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Form\CourseProgramType;
use App\Entity\Course;
use App\Form\CourseType;
use App\Service\SlugGenerator;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[IsGranted('ROLE_ADMIN')]
final class CourseController extends AbstractController
{
    #[Route(
        '/admin/formations',
        name: 'app_admin_course_index',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        CategoryRepository $categoryRepository,
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));

        $categorySlug = $request->query->getString('categorie');
        $category = null;

        if ($categorySlug !== '') {
            $category = $categoryRepository->findOneBy([
                'slug' => $categorySlug,
            ]);

            if ($category === null) {
                throw $this->createNotFoundException(
                    'Catégorie introuvable.'
                );
            }
        }

        $courses = $courseRepository->findAdminPage(
            $page,
            10,
            $category
        );

        $pages = $courses->getPageCount();

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page de formations introuvable.'
            );
        }

        return $this->render('admin/course/index.html.twig', [
            'courses' => $courses,
            'total' => $courses->getTotalCount(),
            'page' => $page,
            'pages' => $pages,
            'categories' => $categoryRepository->findBy(
                [],
                ['name' => 'ASC']
            ),
            'selectedCategorySlug' => $categorySlug,
        ]);
    }

    #[Route(
        '/admin/formations/nouvelle',
        name: 'app_admin_course_new',
        methods: ['GET', 'POST']
    )]
    public function new(
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager,
        SlugGenerator $slugGenerator,
    ): Response {
        $course = new Course();

        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            // Le slug doit exister avant la validation de l’entité.
            $baseSlug = rtrim(
                substr(
                    $slugGenerator->generate($course->getTitle() ?? ''),
                    0,
                    170
                ),
                '-'
            );

            $baseSlug = $baseSlug !== '' ? $baseSlug : 'formation';
            $slug = $baseSlug;
            $suffix = 2;

            while ($courseRepository->findOneBy(['slug' => $slug]) !== null) {
                $slug = $baseSlug.'-'.$suffix;
                ++$suffix;
            }

            $course->setSlug($slug);

            if ($form->isValid()) {
                $entityManager->persist($course);
                $entityManager->flush();

                $this->addFlash(
                    'success',
                    'La formation a été créée. Vous pouvez maintenant ajouter son image et son programme PDF.'
                );

                return $this->redirectToRoute(
                    'app_admin_course_index',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }
        }

        return $this->render('admin/course/form.html.twig', [
            'courseForm' => $form->createView(),
            'isNew' => true,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/formations/{id}/modifier',
        name: 'app_admin_course_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function edit(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $course = $courseRepository->find($id);

        if ($course === null) {
            throw $this->createNotFoundException(
                'Formation introuvable.'
            );
        }

        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $course->setUpdatedAt(new \DateTimeImmutable());

            $entityManager->flush();

            $this->addFlash(
                'success',
                'La formation a été mise à jour.'
            );

            return $this->redirectToRoute(
                'app_admin_course_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/course/form.html.twig', [
            'courseForm' => $form->createView(),
            'isNew' => false,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }


    #[Route(
        '/admin/formations/{id}/image',
        name: 'app_admin_course_image',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function image(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $course = $courseRepository->find($id);

        if ($course === null) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        $form = $this->createForm(CourseImageType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'L’image de la formation a été enregistrée.');

            return $this->redirectToRoute(
                'app_admin_course_image',
                ['id' => $course->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/course/image.html.twig', [
            'course' => $course,
            'imageForm' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/formations/{id}/programme',
        name: 'app_admin_course_program',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function program(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $course = $courseRepository->find($id);

        if ($course === null) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        $form = $this->createForm(CourseProgramType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le programme PDF de la formation a été enregistré.'
            );

            return $this->redirectToRoute(
                'app_admin_course_program',
                ['id' => $course->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/course/program.html.twig', [
            'course' => $course,
            'programForm' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/formations/{id}/publication',
        name: 'app_admin_course_publication',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function publication(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $course = $courseRepository->find($id);

        if ($course === null) {
            throw $this->createNotFoundException(
                'Formation introuvable.'
            );
        }

        if (!$this->isCsrfTokenValid(
            'course_publication_'.$id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide. Rechargez la page.'
            );
        }

        $publication = $request->request->getString('publication');

        if (!in_array($publication, ['0', '1'], true)) {
           throw new BadRequestHttpException(
                'Statut de publication invalide.'
            );
        }

        $course->setIsPublished($publication === '1');
        $course->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $publication === '1'
                ? 'La formation est maintenant publiée.'
                : 'La formation est maintenant masquée.'
        );

        return $this->redirectToRoute(
            'app_admin_course_index',
            ['page' => max(1, $request->request->getInt('page', 1))],
            Response::HTTP_SEE_OTHER
        );
    }

    #[Route(
        '/admin/formations/{id}/supprimer',
        name: 'app_admin_course_delete',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function delete(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $course = $courseRepository->find($id);

        if ($course === null) {
            throw $this->createNotFoundException(
                'Formation introuvable.'
            );
        }

        $hasComments = !$course->getComments()->isEmpty();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'course_delete_'.$id,
                $request->request->getString('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Jeton de sécurité invalide. Rechargez la page.'
                );
            }

            if ($hasComments) {
                $this->addFlash(
                    'error',
                    'Cette formation possède des commentaires. Vous pouvez la masquer, mais pas la supprimer.'
                );

                return $this->redirectToRoute(
                    'app_admin_course_index',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }

            if (
                !$course->getModules()->isEmpty()
                || !$course->getEnrollments()->isEmpty()
            ) {
                $this->addFlash(
                    'error',
                    'Cette formation contient des modules ou des inscriptions. '
                    .'Elle ne peut pas être supprimée. Vous pouvez la dépublier.'
                );

                return $this->redirectToRoute(
                    'app_admin_course_index',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }

            $entityManager->remove($course);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'La formation a été supprimée.'
            );

            return $this->redirectToRoute(
                'app_admin_course_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/course/delete.html.twig', [
            'course' => $course,
            'hasComments' => $hasComments,
        ]);
    }
}
