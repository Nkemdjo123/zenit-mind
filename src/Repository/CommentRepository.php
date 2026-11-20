<?php

namespace App\Repository;

use App\Entity\Comment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Course;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }



    /**
     * @return WindowPage<Comment>
    */
    public function findVisiblePage(
        Course $course,
        int $page,
    ): WindowPage {
        $page = max(1, $page);

        $query = $this->createQueryBuilder('comment')
            ->addSelect('author')
            ->join('comment.author', 'author')
            ->andWhere('comment.course = :course')
            ->andWhere('comment.isVisible = :visible')
            ->setParameter('course', $course)
            ->setParameter('visible', true)
            ->orderBy('comment.createdAt', 'DESC')
            ->addOrderBy('comment.id', 'DESC')
            ->getQuery();

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $query,
            Window::fromPageNumberAndSize($page, 5)
        );
    }

    public function getVisibleAverage(Course $course): ?float
    {
        $average = $this->createQueryBuilder('comment')
            ->select('AVG(comment.rating)')
            ->andWhere('comment.course = :course')
            ->andWhere('comment.isVisible = :visible')
            ->setParameter('course', $course)
            ->setParameter('visible', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $average === null ? null : (float) $average;
    }
    /**
     * @return WindowPage<Comment>
    */
    public function findAdminPage(
        int $page,
        int $limit,
        string $search = '',
        string $visibility = '',
    ): WindowPage {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        $queryBuilder = $this->createQueryBuilder('comment')
            ->addSelect('author', 'course')
            ->join('comment.author', 'author')
            ->join('comment.course', 'course')
            ->orderBy('comment.createdAt', 'DESC')
            ->addOrderBy('comment.id', 'DESC');

        if ($search !== '') {
            $queryBuilder
                ->andWhere(
                    'comment.smallDescription LIKE :search
                    OR comment.fullDescription LIKE :search
                    OR course.title LIKE :search
                    OR author.firstName LIKE :search
                    OR author.lastName LIKE :search'
                )
                ->setParameter('search', '%'.$search.'%');
        }

        if (in_array($visibility, ['visible', 'hidden'], true)) {
            $queryBuilder
                ->andWhere('comment.isVisible = :visible')
                ->setParameter('visible', $visibility === 'visible');
        }

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $queryBuilder->getQuery(),
            Window::fromPageNumberAndSize($page, $limit)
        );
    }
    }
