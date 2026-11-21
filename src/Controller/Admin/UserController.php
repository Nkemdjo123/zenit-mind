<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use App\Form\UserRoleType;
use Symfony\Component\Form\FormError;
use App\Form\AdminUserType;
use App\Security\EmailVerifier;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[IsGranted('ROLE_ADMIN')]
final class UserController extends AbstractController
{
    #[Route(
        '/admin/utilisateurs',
        name: 'app_admin_user_index',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        UserRepository $userRepository,
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;

        $search = mb_substr(
            trim($request->query->getString('q')),
            0,
            180
        );

        $status = $request->query->getString('status');

        if (!in_array($status, ['', 'active', 'inactive'], true)) {
            $status = '';
        }

        $role = $request->query->getString('role');

        if (!in_array($role, ['', 'learner', 'trainer', 'admin'], true)) {
            $role = '';
        }

        $users = $userRepository->findAdminPage(
            $page,
            $limit,
            $search,
            $status,
            $role
        );

        $total = $users->getTotalCount();
        $pages = $users->getPageCount();

        if ($page > $pages) {
            throw $this->createNotFoundException(
                'Page d’utilisateurs introuvable.'
            );
        }

        return $this->render('admin/user/index.html.twig', [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'status' => $status,
            'selectedRole' => $role,
        ]);
    }

    #[Route(
        '/admin/utilisateurs/nouveau',
        name: 'app_admin_user_new',
        methods: ['GET', 'POST']
    )]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        EmailVerifier $emailVerifier,
    ): Response {
        $user = new User();
        $user->setIsActive(true);
        $user->setIsVerified(false);

        $form = $this->createForm(AdminUserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            /** @var string $role */
            $role = $form->get('role')->getData();

            $user->setRoles([$role]);

            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );

            $entityManager->persist($user);
            $entityManager->flush();

            $emailVerifier->sendEmailConfirmation(
                'app_verify_email',
                $user,
                (new TemplatedEmail())
                    ->from(new Address(
                        'no-reply@zenit-mind.test',
                        'Zenit Mind'
                    ))
                    ->to((string) $user->getEmail())
                    ->subject('Confirmez votre adresse e-mail — Zenit Mind')
                    ->htmlTemplate(
                        'registration/confirmation_email.html.twig'
                    )
            );

            $this->addFlash(
                'success',
                'Le compte a été créé. Un e-mail de confirmation '
                .'a été mis en file d’envoi.'
            );

            return $this->redirectToRoute(
                'app_admin_user_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('admin/user/new.html.twig', [
            'userForm' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    #[Route(
        '/admin/utilisateurs/{id}/activation',
        name: 'app_admin_user_activation',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function activation(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $userRepository->find($id);

        if ($user === null) {
            throw $this->createNotFoundException(
                'Utilisateur introuvable.'
            );
        }

        if (!$this->isCsrfTokenValid(
            'user_activation_'.$user->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire a expiré. Veuillez recommencer.'
            );
        }

        $currentUser = $this->getUser();

        if (
            !$currentUser instanceof User
            || $currentUser->getId() === $user->getId()
            || in_array('ROLE_ADMIN', $user->getRoles(), true)
        ) {
            throw $this->createAccessDeniedException(
                'Le statut de ce compte administrateur ne peut pas être modifié ici.'
            );
        }

        $active = $request->request->getString('active');

        if (!in_array($active, ['0', '1'], true)) {
            throw new BadRequestHttpException(
                'Statut de compte invalide.'
            );
        }

        $user->setIsActive($active === '1');
        $user->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $active === '1'
                ? 'Le compte a été activé.'
                : 'Le compte a été désactivé.'
        );

        return $this->redirectToRoute(
            'app_admin_user_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    #[Route(
        '/admin/utilisateurs/{id}/role',
        name: 'app_admin_user_role',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function role(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $userRepository->find($id);

        if ($user === null) {
            throw $this->createNotFoundException(
                'Utilisateur introuvable.'
            );
        }

        $existingRoles = $user->getRoles();

        $isAdmin = in_array('ROLE_ADMIN', $existingRoles, true);
        $isTrainer = in_array('ROLE_TRAINER', $existingRoles, true);

        $email = mb_strtolower(trim((string) $user->getEmail()));

        if ($isAdmin && str_starts_with($email, 'admin')) {
            throw $this->createAccessDeniedException(
                'Cet administrateur est protégé contre la rétrogradation.'
            );
        }

        $currentRole = $isAdmin
            ? 'ROLE_ADMIN'
            : ($isTrainer ? 'ROLE_TRAINER' : 'ROLE_USER');

        $form = $this->createForm(UserRoleType::class, [
            'role' => $currentRole,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedRole = $form->get('role')->getData();

            if (
                $selectedRole === 'ROLE_USER'
                && !$user->getTaughtCourses()->isEmpty()
            ) {
                $form->get('role')->addError(new FormError(
                    'Cet utilisateur possède des formations. '
                    .'Réattribuez-les à un autre formateur avant de le passer apprenant.'
                ));
            } else {
                $roles = [$selectedRole];

                // Un formateur qui devient administrateur reste aussi formateur.
                if ($selectedRole === 'ROLE_ADMIN' && $isTrainer) {
                    $roles[] = 'ROLE_TRAINER';
                }

                $user->setRoles($roles);
                $user->setUpdatedAt(new \DateTimeImmutable());

                $entityManager->flush();

                $this->addFlash(
                    'success',
                    'Le rôle de l’utilisateur a été mis à jour.'
                );

                return $this->redirectToRoute(
                    'app_admin_user_index',
                    [],
                    Response::HTTP_SEE_OTHER
                );
            }
        }

        return $this->render('admin/user/role.html.twig', [
            'user' => $user,
            'roleForm' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }
}