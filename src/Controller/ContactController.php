<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ContactType;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface as MailerTransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Exception\TransportException as MessengerTransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        MailerInterface $mailer,
        LoggerInterface $logger,
        #[Autowire(service: 'limiter.contact')]
        RateLimiterFactoryInterface $contactLimiter,
    ): Response {
        $user = $this->getUser();

        $form = $this->createForm(ContactType::class, [
            'fullName' => $user instanceof User
                ? $user->getFirstName().' '.$user->getLastName()
                : '',
            'email' => $user instanceof User ? $user->getEmail() : '',
        ]);

        $form->handleRequest($request);

        $status = $form->isSubmitted()
            ? Response::HTTP_UNPROCESSABLE_ENTITY
            : Response::HTTP_OK;

        $retryAfter = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $recipient = $data['recipient'];

            if (
                !$recipient instanceof User
                || !$recipient->isActive()
                || !$recipient->isVerified()
                || !in_array('ROLE_ADMIN', $recipient->getRoles(), true)
            ) {
                $form->get('recipient')->addError(
                    new FormError('Ce destinataire n’est plus disponible.')
                );
            } else {
                $limit = $contactLimiter
                    ->create($request->getClientIp() ?? 'unknown')
                    ->consume(1);

                if (!$limit->isAccepted()) {
                    $retryAfter = max(
                        1,
                        $limit->getRetryAfter()->getTimestamp() - time()
                    );

                    $form->addError(new FormError(sprintf(
                        'Trop de messages. Réessayez dans environ %d minute(s).',
                        (int) ceil($retryAfter / 60)
                    )));

                    $status = Response::HTTP_TOO_MANY_REQUESTS;
                } else {
                    $email = (new Email())
                        ->from(new Address(
                            'no-reply@zenit-mind.test',
                            'Zenit Mind'
                        ))
                        ->to((string) $recipient->getEmail())
                        ->replyTo($data['email'])
                        ->subject('[Contact Zenit Mind] '.$data['subject'])
                        ->text(sprintf(
                            "Nom : %s\nAdresse e-mail : %s\n\nMessage :\n%s",
                            $data['fullName'],
                            $data['email'],
                            $data['message']
                        ));

                    try {
                        $mailer->send($email);

                        $this->addFlash(
                            'success',
                            'Votre message a été pris en charge pour envoi.'
                        );

                        return $this->redirectToRoute(
                            'app_contact',
                            [],
                            Response::HTTP_SEE_OTHER
                        );
                    } catch (MailerTransportException | MessengerTransportException $exception) {
                        $logger->error(
                            'Échec de la prise en charge du message de contact.',
                            ['exception_class' => $exception::class]
                        );

                        $form->addError(new FormError(
                            'L’envoi est momentanément indisponible. Réessayez plus tard.'
                        ));

                        $status = Response::HTTP_SERVICE_UNAVAILABLE;
                    }
                }
            }
        }

        $response = new Response(status: $status);

        if ($retryAfter !== null) {
            $response->headers->set('Retry-After', (string) $retryAfter);
        }

        return $this->render('contact/index.html.twig', [
            'contactForm' => $form->createView(),
        ], $response);
    }
}