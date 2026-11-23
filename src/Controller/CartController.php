<?php

namespace App\Controller;

use App\Entity\Enrollment;
use App\Entity\User;
use App\Repository\CourseRepository;
use App\Repository\EnrollmentRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[IsGranted('ROLE_USER')]
final class CartController extends AbstractController
{
    #[Route('/panier', name: 'app_cart_index', methods: ['GET'])]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
    ): Response {
        $user = $this->getLearner();
        $key = 'course_cart_'.$user->getId();
        $ids = $this->getIds($request, $key);

        $courses = $ids === [] ? [] : $courseRepository->findBy(
            ['id' => $ids, 'isPublished' => true],
            ['title' => 'ASC', 'id' => 'ASC']
        );

        $enrolledIds = [];

        if ($ids !== []) {
            $enrollments = $enrollmentRepository->findBy([
                'learner' => $user,
                'course' => $ids,
            ]);

            foreach ($enrollments as $enrollment) {
                $enrolledIds[] = $enrollment->getCourse()->getId();
            }
        }

        // Retirer les formations indisponibles ou déjà suivies.
        $courses = array_values(array_filter(
            $courses,
            static fn ($course): bool =>
                !in_array($course->getId(), $enrolledIds, true)
        ));

        $ids = array_map(
            static fn ($course): int => $course->getId(),
            $courses
        );

        sort($ids);
        $request->getSession()->set($key, $ids);

        $totalInCents = array_sum(array_map(
            static fn ($course): int => $course->getPriceInCents(),
            $courses
        ));

        $response = $this->render('cart/index.html.twig', [
            'courses' => $courses,
            'totalInCents' => $totalInCents,
            'confirmationTokenId' => $this->confirmationTokenId($ids),
        ]);

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    #[Route(
        '/panier/ajouter/{id}',
        name: 'app_cart_add',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function add(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
    ): Response {
        $user = $this->getLearner();

        if (!$this->isCsrfTokenValid(
            'cart_add_'.$id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire a expiré. Rechargez la page.'
            );
        }

        $course = $courseRepository->findOneBy([
            'id' => $id,
            'isPublished' => true,
        ]);

        if ($course === null) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        $existing = $enrollmentRepository->findOneBy([
            'learner' => $user,
            'course' => $course,
        ]);

        $key = 'course_cart_'.$user->getId();
        $ids = $this->getIds($request, $key);

        if ($existing !== null) {
            $this->addFlash('info', 'Vous êtes déjà inscrit à cette formation.');
        } elseif (in_array($id, $ids, true)) {
            $this->addFlash('info', 'Cette formation est déjà dans votre panier.');
        } elseif (count($ids) >= 50) {
            $this->addFlash('warning', 'Votre panier est limité à 50 formations.');
        } else {
            $ids[] = $id;
            $request->getSession()->set($key, $ids);

            $this->addFlash('success', 'La formation a été ajoutée au panier.');
        }

        return $this->redirectToRoute(
            'app_cart_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    #[Route(
        '/panier/retirer/{id}',
        name: 'app_cart_remove',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function remove(int $id, Request $request): Response
    {
        $user = $this->getLearner();

        if (!$this->isCsrfTokenValid(
            'cart_remove_'.$id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire a expiré. Rechargez la page.'
            );
        }

        $key = 'course_cart_'.$user->getId();
        $ids = array_values(array_filter(
            $this->getIds($request, $key),
            static fn (int $courseId): bool => $courseId !== $id
        ));

        $request->getSession()->set($key, $ids);
        $this->addFlash('success', 'La formation a été retirée du panier.');

        return $this->redirectToRoute(
            'app_cart_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    #[Route(
        '/panier/confirmer',
        name: 'app_cart_confirm',
        methods: ['POST']
    )]
    public function confirm(
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $this->getLearner();
        $key = 'course_cart_'.$user->getId();
        $ids = $this->getIds($request, $key);

        if (!$this->isCsrfTokenValid(
            $this->confirmationTokenId($ids),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Votre panier a changé ou le formulaire a expiré. Rechargez la page.'
            );
        }

        if ($ids === []) {
            $this->addFlash('info', 'Votre panier est vide.');

            return $this->redirectToRoute(
                'app_cart_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        try {
            $created = $entityManager->wrapInTransaction(
                function (EntityManagerInterface $manager) use (
                    $ids,
                    $user,
                    $courseRepository,
                    $enrollmentRepository,
                ): int {
                    $courses = $courseRepository->findBy([
                        'id' => $ids,
                        'isPublished' => true,
                    ]);

                    if (count($courses) !== count($ids)) {
                        throw new \DomainException(
                            'Une formation est devenue indisponible. Vérifiez votre panier avant de confirmer à nouveau.'
                        );
                    }

                    $created = 0;

                    foreach ($courses as $course) {
                        $existing = $enrollmentRepository->findOneBy([
                            'learner' => $user,
                            'course' => $course,
                        ]);

                        if ($existing !== null) {
                            continue;
                        }

                        $enrollment = new Enrollment();
                        $enrollment->setLearner($user);
                        $enrollment->setCourse($course);

                        $manager->persist($enrollment);
                        ++$created;
                    }

                    return $created;
                }
            );
        } catch (\DomainException $exception) {
            $this->addFlash('warning', $exception->getMessage());

            return $this->redirectToRoute(
                'app_cart_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        } catch (UniqueConstraintViolationException) {
            $this->addFlash(
                'warning',
                'Une inscription simultanée a été détectée. Vérifiez puis confirmez à nouveau votre panier.'
            );

            return $this->redirectToRoute(
                'app_cart_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        $request->getSession()->remove($key);

        $this->addFlash(
            'success',
            sprintf(
                '%d nouvelle(s) inscription(s) enregistrée(s).',
                $created
            )
        );

        return $this->redirectToRoute(
            'app_learner_course_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    private function getLearner(): User
    {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
            || $this->isGranted('ROLE_ADMIN')
        ) {
            throw $this->createAccessDeniedException(
                'Cet espace est réservé aux comptes apprenants actifs et vérifiés.'
            );
        }

        return $user;
    }

    /**
     * @return list<int>
     */
    private function getIds(Request $request, string $key): array
    {
        $stored = $request->getSession()->get($key, []);

        if (!is_array($stored)) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(
            $stored,
            static fn ($id): bool => is_int($id) && $id > 0
        )));

        $ids = array_slice($ids, 0, 50);
        sort($ids);

        return $ids;
    }

    /**
     * @param list<int> $ids
     */
    private function confirmationTokenId(array $ids): string
    {
        return 'cart_confirm_'.hash('sha256', implode(',', $ids));
    }
}