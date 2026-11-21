<?php

namespace App\Repository;

use App\Entity\News;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;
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
     * @return WindowPage<News>
    */
    public function findPublishedPage(
        int $page = 1,
        int $limit = 6,
    ): WindowPage {
        $page = max(1, $page);
        $limit = max(1, $limit);

        $query = $this->createQueryBuilder('n')
            ->andWhere('n.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('n.createdAt', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->getQuery();

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $query,
            Window::fromPageNumberAndSize($page, $limit)
        );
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

    /**
    * @return WindowPage<News>
    */
    public function findAdminPage(
        int $page = 1,
        int $limit = 10,
    ): WindowPage {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        $query = $this->createQueryBuilder('article')
            ->orderBy('article.createdAt', 'DESC')
            ->addOrderBy('article.id', 'DESC')
            ->getQuery();

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $query,
            Window::fromPageNumberAndSize($page, $limit)
        );
    }
}