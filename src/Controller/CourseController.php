<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\CourseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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
        $total = count($courses);
        $pages = max(1, (int) ceil($total / 9));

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
    methods: ['GET'],
    )]
    public function show(
        string $slug,
        CourseRepository $courseRepository,
    ): Response {
        $course = $courseRepository->findOneBy([
            'slug' => $slug,
            'isPublished' => true,
        ]);

        if ($course === null) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        return $this->render('course/show.html.twig', [
            'course' => $course,
        ]);
    }
}