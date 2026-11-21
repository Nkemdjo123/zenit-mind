<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;


/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
    * @return User[]
    */
    public function findContactAdministrators(): array
    {
        $users = $this->findBy(
            ['isActive' => true, 'isVerified' => true],
            ['lastName' => 'ASC', 'firstName' => 'ASC', 'id' => 'ASC'],
        );

        return array_values(array_filter(
            $users,
            static fn (User $user): bool =>
                in_array('ROLE_ADMIN', $user->getRoles(), true),
        ));
    }

    /**
     * @return User[]
    */
    public function findAvailableTrainers(): array
    {
        $users = $this->findBy(
            ['isActive' => true, 'isVerified' => true],
            ['lastName' => 'ASC', 'firstName' => 'ASC', 'id' => 'ASC'],
        );

        return array_values(array_filter(
            $users,
            static fn (User $user): bool =>
                in_array('ROLE_TRAINER', $user->getRoles(), true),
        ));
    }

    /**
     * @return WindowPage<User>
     */
    public function findAdminPage(
        int $page,
        int $limit,
        string $search = '',
        string $status = '',
        string $role = '',
    ): WindowPage {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        $queryBuilder = $this->createQueryBuilder('account')
            ->orderBy('account.createdAt', 'DESC')
            ->addOrderBy('account.id', 'DESC');

        if ($search !== '') {
            $queryBuilder
                ->andWhere(
                    'account.firstName LIKE :search
                    OR account.lastName LIKE :search
                    OR account.email LIKE :search'
                )
                ->setParameter('search', '%'.$search.'%');
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $queryBuilder
                ->andWhere('account.isActive = :active')
                ->setParameter('active', $status === 'active');
        }

        // Recherche des rôles dans leur représentation JSON sous MySQL.
        // Les guillemets délimitent le rôle et ! échappe le caractère _.
        if ($role === 'admin') {
            $queryBuilder
                ->andWhere("account.roles LIKE :adminRole ESCAPE '!'")
                ->setParameter('adminRole', '%"ROLE!_ADMIN"%');
        } elseif ($role === 'trainer') {
            $queryBuilder
                ->andWhere("account.roles LIKE :trainerRole ESCAPE '!'")
                ->setParameter('trainerRole', '%"ROLE!_TRAINER"%');
        } elseif ($role === 'learner') {
            $queryBuilder
                ->andWhere("account.roles NOT LIKE :adminRole ESCAPE '!'")
                ->andWhere("account.roles NOT LIKE :trainerRole ESCAPE '!'")
                ->setParameter('adminRole', '%"ROLE!_ADMIN"%')
                ->setParameter('trainerRole', '%"ROLE!_TRAINER"%');
        }

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $queryBuilder->getQuery(),
            Window::fromPageNumberAndSize($page, $limit)
        );
    }
}
