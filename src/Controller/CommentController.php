<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class CommentController extends AbstractController
{
    #[Route(
        '/commentaires/{id}/reformuler',
        name: 'app_comment_rewrite',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function rewrite(
        int $id,
        Request $request,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException(
                'Votre compte ne permet pas de modifier un avis.'
            );
        }

        $comment = $commentRepository->find($id);

        if ($comment === null) {
            throw $this->createNotFoundException(
                'Commentaire introuvable.'
            );
        }

        if ($comment->getAuthor()?->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException(
                'Vous pouvez uniquement reformuler votre propre avis.'
            );
        }

        $course = $comment->getCourse();

        if ($course === null || !$course->isPublished()) {
            throw $this->createNotFoundException(
                'Formation introuvable.'
            );
        }

        if ($comment->isVisible()) {
            throw $this->createAccessDeniedException(
                'Seuls les avis masqués peuvent être reformulés.'
            );
        }

        $form = $this->createForm(CommentType::class, $comment, [
            'csrf_token_id' => 'comment_rewrite_'.$comment->getId(),
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // La reformulation ne republie pas automatiquement l’avis.
            $comment->setIsVisible(false);

            $entityManager->flush();

            $this->addFlash(
                'success',
                'Votre avis a été reformulé. Il reste masqué '
                .'dans l’attente de sa validation par un administrateur.'
            );

            return $this->redirectToRoute(
                'app_course_show',
                [
                    'slug' => $course->getSlug(),
                    '_fragment' => 'commentaires',
                ],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('comment/rewrite.html.twig', [
            'course' => $course,
            'commentForm' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }
}