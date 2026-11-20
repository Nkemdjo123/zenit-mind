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

        if ($status === 'active' || $status === 'inactive') {
            $queryBuilder
                ->andWhere('account.isActive = :active')
                ->setParameter('active', $status === 'active');
        }

        $paginator = new OffsetPaginator(fetchJoinCollection: false);

        return $paginator->paginate(
            $queryBuilder->getQuery(),
            Window::fromPageNumberAndSize($page, $limit)
        );
    }
}
