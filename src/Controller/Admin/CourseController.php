<?php

namespace App\Controller\Admin;

use App\Form\CourseImageType;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Form\CourseProgramType;

#[IsGranted('ROLE_ADMIN')]
final class CourseController extends AbstractController
{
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
}