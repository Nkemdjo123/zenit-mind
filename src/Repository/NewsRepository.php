<?php

namespace App\Repository;

use App\Entity\News;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<News>
 */
class NewsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, News::class);
    }

    /**
     * @return Paginator<News>
     */
    public function findPublishedPage(
        int $page = 1,
        int $limit = 6,
    ): Paginator {
        $page = max(1, $page);
        $limit = max(1, $limit);

        $query = $this->createQueryBuilder('n')
            ->andWhere('n.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('n.createdAt', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery();

        return new Paginator($query, fetchJoinCollection: false);
    }

    /**
     * @return News[]
     */
    public function findLatestPublished(int $limit = 4): array
    {
        return $this->findBy(
            ['isPublished' => true],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
            max(1, $limit),
        );
    }
}