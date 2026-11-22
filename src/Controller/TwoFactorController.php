<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\TwoFactorSetupType;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class TwoFactorController extends AbstractController
{
    #[Route(
        '/profil/double-authentification',
        name: 'app_two_factor_setup',
        methods: ['GET', 'POST']
    )]
    public function setup(
        Request $request,
        TotpAuthenticatorInterface $totpAuthenticator,
        EntityManagerInterface $entityManager,
        #[Target('two_factor_setup')]
        RateLimiterFactoryInterface $setupLimiter,
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException();
        }

        $session = $request->getSession();
        $sessionKey = 'two_factor_setup_'.$user->getId();

        if ($user->isTotpAuthenticationEnabled()) {
            $session->remove($sessionKey);

            return $this->privateResponse([
                'enabled' => true,
            ]);
        }

        $pending = $session->get($sessionKey);

        $pendingIsValid = is_array($pending)
            && isset($pending['secret'], $pending['expiresAt'])
            && is_string($pending['secret'])
            && is_int($pending['expiresAt'])
            && $pending['expiresAt'] > time();

        if (!$pendingIsValid) {
            $session->remove($sessionKey);

            if ($request->isMethod('POST')) {
                $this->addFlash(
                    'error',
                    'La configuration a expiré. Scannez le nouveau QR code.'
                );

                return $this->redirectToRoute(
                    'app_two_factor_setup',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }

            $pending = [
                'secret' => $totpAuthenticator->generateSecret(),
                'expiresAt' => time() + 600,
            ];

            $session->set($sessionKey, $pending);
        }

        $limiter = $setupLimiter->create((string) $user->getId());

        if (
            $request->isMethod('POST')
            && !$limiter->consume(1)->isAccepted()
        ) {
            throw new TooManyRequestsHttpException(
                900,
                'Trop de tentatives. Réessayez dans quinze minutes.'
            );
        }

        // La clé provisoire ne modifie pas encore l’utilisateur en base.
        $candidate = clone $user;
        $candidate->setTotpSecret($pending['secret']);

        $form = $this->createForm(TwoFactorSetupType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $code = (string) $form->get('code')->getData();

            if ($totpAuthenticator->checkCode($candidate, $code)) {
                $user->setTotpSecret($pending['secret']);
                $user->setTotpEnabled(true);
                $user->setUpdatedAt(new \DateTimeImmutable());

                $entityManager->flush();

                $session->remove($sessionKey);
                $session->migrate(true);

                $this->addFlash(
                    'success',
                    'La double authentification est activée.'
                );

                return $this->redirectToRoute(
                    'app_profile',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }

            $form->get('code')->addError(new FormError(
                'Ce code est incorrect ou expiré. Utilisez le code actuel de votre application.'
            ));
        }

        $qrCode = new QrCode(
            data: $totpAuthenticator->getQRContent($candidate),
            size: 256,
            margin: 12
        );

        $qrCodeDataUri = (new SvgWriter())
            ->write($qrCode)
            ->getDataUri();

        return $this->privateResponse([
            'enabled' => false,
            'secret' => $pending['secret'],
            'qrCodeDataUri' => $qrCodeDataUri,
            'setupForm' => $form->createView(),
        ], $form->isSubmitted()
            ? Response::HTTP_UNPROCESSABLE_ENTITY
            : Response::HTTP_OK
        );
    }

    private function privateResponse(
        array $parameters,
        int $status = Response::HTTP_OK,
    ): Response {
        $response = $this->render(
            'profile/two_factor.html.twig',
            $parameters,
            new Response(status: $status)
        );

        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    #[Route(
        '/profil/double-authentification/secours',
        name: 'app_two_factor_backup_codes',
        methods: ['GET', 'POST']
    )]
    public function backupCodes(
        Request $request,
        TotpAuthenticatorInterface $totpAuthenticator,
        EntityManagerInterface $entityManager,
        #[Target('two_factor_setup')]
        RateLimiterFactoryInterface $setupLimiter,
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            throw $this->createAccessDeniedException();
        }

        if (!$user->isTotpAuthenticationEnabled()) {
            $this->addFlash(
                'error',
                'Activez d’abord la double authentification.'
            );

            return $this->redirectToRoute(
                'app_two_factor_setup',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        $session = $request->getSession();
        $displayKey = 'two_factor_backup_display_'.$user->getId();

        if (
            $request->isMethod('POST')
            && !$setupLimiter->create('backup_'.$user->getId())
                ->consume(1)->isAccepted()
        ) {
            throw new TooManyRequestsHttpException(
                900,
                'Trop de tentatives. Réessayez dans quinze minutes.'
            );
        }

        $form = $this->createForm(TwoFactorSetupType::class, null, [
            'csrf_token_id' => 'two_factor_backup_codes',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $code = (string) $form->get('code')->getData();

            if ($totpAuthenticator->checkCode($user, $code)) {
                $codes = [];

                for ($i = 0; $i < 10; ++$i) {
                    $codes[] = bin2hex(random_bytes(16));
                }

                $user->replaceBackupCodes($codes);
                $user->setUpdatedAt(new \DateTimeImmutable());

                $entityManager->flush();

                // Affichage temporaire, uniquement dans cette session.
                $session->set($displayKey, [
                    'codes' => $codes,
                    'expiresAt' => time() + 300,
                ]);

                return $this->redirectToRoute(
                    'app_two_factor_backup_codes',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }

            $form->get('code')->addError(new FormError(
                'Le code de votre application est incorrect ou expiré.'
            ));
        }

        $codes = [];

        if ($request->isMethod('GET')) {
            // Les codes sont retirés de la session dès leur affichage.
            $display = $session->remove($displayKey);

            if (
                is_array($display)
                && isset($display['codes'], $display['expiresAt'])
                && is_array($display['codes'])
                && $display['expiresAt'] > time()
            ) {
                $codes = $display['codes'];
            }
        }

        $response = $this->render('profile/backup_codes.html.twig', [
            'backupCodes' => $codes,
            'remainingCount' => $user->getBackupCodesCount(),
            'backupForm' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));

        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}