<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class UserActivitySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly UserRepository $userRepository,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onKernelController',
        ];
    }

    public function onKernelController(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $route = $event->getRequest()->attributes->get('_route');

        if (!is_string($route) || !str_starts_with($route, 'app_')) {
            return;
        }

        if (in_array($route, ['app_login', 'app_logout'], true)) {
            return;
        }

        if (
            $this->security->isGranted('IS_AUTHENTICATED_2FA_IN_PROGRESS')
            || !$this->security->isGranted('IS_AUTHENTICATED_FULLY')
        ) {
            return;
        }

        $user = $this->security->getUser();

        if (
            !$user instanceof User
            || $user->getId() === null
            || !$user->isActive()
            || !$user->isVerified()
        ) {
            return;
        }

        $this->userRepository->recordActivity($user->getId());
    }
}
