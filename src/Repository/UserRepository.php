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
    // utilisateur actif

    public function recordActivity(int $userId): void
    {
        $now = new \DateTimeImmutable();
        $threshold = $now->modify('-1 minute');

        $this->getEntityManager()
            ->createQueryBuilder()
            ->update(User::class, 'account')
            ->set('account.lastActivityAt', ':now')
            ->where('account.id = :id')
            ->andWhere('account.isActive = :active')
            ->andWhere('account.isVerified = :verified')
            ->andWhere(
                'account.lastActivityAt IS NULL
                OR account.lastActivityAt <= :threshold'
            )
            ->setParameter('now', $now, \Doctrine\DBAL\Types\Types::DATETIME_IMMUTABLE)
            ->setParameter(
                'threshold',
                $threshold,
                \Doctrine\DBAL\Types\Types::DATETIME_IMMUTABLE
            )
            ->setParameter('id', $userId)
            ->setParameter('active', true)
            ->setParameter('verified', true)
            ->getQuery()
            ->execute();
    }
    /**
     * @return array{
     *     users: array,
     *     total: int,
     *     pages: int
     * }
     */
    public function findRecentlyActivePage(
        \DateTimeImmutable $since,
        int $page = 1,
        int $limit = 10,
    ): array {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        $builder = $this->createQueryBuilder('account')
            ->andWhere('account.lastActivityAt >= :since')
            ->andWhere('account.isActive = :active')
            ->andWhere('account.isVerified = :verified')
            ->setParameter(
                'since',
                $since,
                \Doctrine\DBAL\Types\Types::DATETIME_IMMUTABLE
            )
            ->setParameter('active', true)
            ->setParameter('verified', true);

        $countBuilder = clone $builder;

        $total = (int) $countBuilder
            ->select('COUNT(account.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $users = $builder
            ->select(
                'account.id',
                'account.firstName',
                'account.lastName',
                'account.email',
                'account.roles',
                'account.lastActivityAt'
            )
            ->orderBy('account.lastActivityAt', 'DESC')
            ->addOrderBy('account.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return [
            'users' => $users,
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $limit)),
        ];
    }
}
