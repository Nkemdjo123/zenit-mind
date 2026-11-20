<?php

namespace App\Controller\Admin;

use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface as MailerTransportException;
use Symfony\Component\Messenger\Exception\TransportException as MessengerTransportException;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[IsGranted('ROLE_ADMIN')]
final class CommentController extends AbstractController
{
    #[Route(
        '/admin/commentaires',
        name: 'app_admin_comment_index',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        CommentRepository $commentRepository,
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));

        $search = mb_substr(
            trim($request->query->getString('q')),
            0,
            180
        );

        $visibility = $request->query->getString('visibility');

        if (!in_array($visibility, ['', 'visible', 'hidden'], true)) {
            $visibility = '';
        }

        $comments = $commentRepository->findAdminPage(
            $page,
            10,
            $search,
            $visibility
        );

        $pages = $comments->getPageCount();

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page de commentaires introuvable.'
            );
        }

        return $this->render('admin/comment/index.html.twig', [
            'comments' => $comments,
            'total' => $comments->getTotalCount(),
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'visibility' => $visibility,
        ]);
    }

    #[Route(
        '/admin/commentaires/{id}/visibilite',
        name: 'app_admin_comment_visibility',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function visibility(
        int $id,
        Request $request,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer,
        LoggerInterface $logger,
    ): Response {
        $comment = $commentRepository->find($id);

        if ($comment === null) {
            throw $this->createNotFoundException(
                'Commentaire introuvable.'
            );
        }

        if (!$this->isCsrfTokenValid(
            'comment_visibility_'.$comment->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire a expiré. Veuillez recommencer.'
            );
        }

        $visible = $request->request->getString('visible');

        if (!in_array($visible, ['0', '1'], true)) {
            throw new BadRequestHttpException(
                'Visibilité invalide.'
            );
        }

        $newVisibility = $visible === '1';
        $wasVisible = $comment->isVisible();

        if ($wasVisible === $newVisibility) {
            $this->addFlash(
                'success',
                'Ce commentaire possède déjà la visibilité demandée.'
            );

            return $this->redirectToRoute(
                'app_admin_comment_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        $comment->setIsVisible($newVisibility);
        $entityManager->flush();

        if (!$newVisibility) {
            $author = $comment->getAuthor();
            $course = $comment->getCourse();
            $rewriteUrl = $this->generateUrl(
                'app_comment_rewrite',
                ['id' => $comment->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            $email = (new Email())
                ->from('no-reply@zenit-mind.test')
                ->to((string) $author->getEmail())
                ->subject('Votre avis sur Zenit Mind demande une reformulation')
                ->text(sprintf(
                    "Bonjour %s,\n\n"
                    ."Votre avis sur la formation « %s » a été masqué "
                    ."par l’équipe de modération.\n\n"
                    ."Résumé de votre avis :\n%s\n\n"
                    ."Merci de reformuler votre commentaire avec des propos "
                    ."respectueux, constructifs et en rapport avec la formation.\n\n"
                    ."Connectez-vous à votre compte puis ouvrez ce lien :\n%s\n\n"
                    ."Votre avis restera masqué jusqu’à sa validation "
                    ."par un administrateur.\n\n"
                    ."L’équipe Zenit Mind",
                    $author->getFirstName(),
                    $course->getTitle(),
                    $comment->getSmallDescription() ?? '',
                    $rewriteUrl
                ));

            try {
                $mailer->send($email);
            } catch (
                MailerTransportException | MessengerTransportException $exception
            ) {
                $logger->error(
                    'Échec de la notification de modération.',
                    [
                        'comment_id' => $comment->getId(),
                        'exception_class' => $exception::class,
                    ]
                );

                $this->addFlash(
                    'error',
                    'Le commentaire a été masqué, mais la notification '
                    .'n’a pas pu être prise en charge.'
                );

                return $this->redirectToRoute(
                    'app_admin_comment_index',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }
        }

        $this->addFlash(
            'success',
            $newVisibility
                ? 'Le commentaire est maintenant visible.'
                : 'Le commentaire a été masqué. '
                    .'Une notification a été mise en file d’envoi pour son auteur.'
        );

        return $this->redirectToRoute(
            'app_admin_comment_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }
}