<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\RateLimiter\DefaultLoginRateLimiter;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

final class SecurityController extends AbstractController
{
    #[Route(
        path: '/login',
        name: 'app_login',
        methods: ['GET', 'POST']
    )]
    public function login(
        Request $request,
        AuthenticationUtils $authenticationUtils,
        #[Autowire(service: 'security.login_throttling.main.limiter')]
        DefaultLoginRateLimiter $loginLimiter,
    ): Response {
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        // Consulte le compteur correspondant au dernier identifiant utilisé.
        $limiterRequest = clone $request;
        $limiterRequest->attributes->set(
            SecurityRequestAttributes::LAST_USERNAME,
            $lastUsername
        );

        $limit = $loginLimiter->peek($limiterRequest);

        $isBlocked = !$limit->isAccepted()
            || $limit->getRemainingTokens() <= 0;

        $retryAfterSeconds = $isBlocked
            ? max(1, $limit->getRetryAfter()->getTimestamp() - time())
            : 0;

        $response = $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
            'loginBlocked' => $isBlocked,
            'retryAfterSeconds' => $retryAfterSeconds,
        ]);

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException(
            'La déconnexion est interceptée par le firewall.'
        );
    }
}
