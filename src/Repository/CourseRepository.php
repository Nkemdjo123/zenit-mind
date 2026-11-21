<?php

namespace App\Repository;

use App\Entity\Course;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;
use App\Entity\Category;
use App\Entity\User;

/**
 * @extends ServiceEntityRepository<Course>
 */
class CourseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Course::class);
    }


    public function findLatestPublished(): array
    {
        return $this->createQueryBuilder('course')
            ->addSelect('category', 'level')
            ->join('course.category', 'category')
            ->join('course.level', 'level')
            ->andWhere('course.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('course.createdAt', 'DESC')
            ->addOrderBy('course.id', 'DESC')
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return WindowPage<Course>
    */
    public function findPublishedPage(
        int $page,
        int $limit,
        ?Category $category = null,
    ): WindowPage {
        $page = max(1, $page);
        $limit = max(1, $limit);

        $queryBuilder = $this->createQueryBuilder('course')
            ->addSelect('category', 'level')
            ->join('course.category', 'category')
            ->join('course.level', 'level')
            ->andWhere('course.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('course.createdAt', 'DESC')
            ->addOrderBy('course.id', 'DESC');

        if ($category !== null) {
            $queryBuilder
                ->andWhere('course.category = :selectedCategory')
                ->setParameter('selectedCategory', $category);
        }

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $queryBuilder->getQuery(),
            Window::fromPageNumberAndSize($page, $limit)
        );
    }

    /**
     * @return WindowPage<Course>
     */
    public function findAdminPage(
        int $page = 1,
        int $limit = 10,
        ?Category $category = null,
    ): WindowPage {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        $queryBuilder = $this->createQueryBuilder('course')
            ->addSelect('category', 'level', 'trainer')
            ->join('course.category', 'category')
            ->join('course.level', 'level')
            ->join('course.trainer', 'trainer')
            ->orderBy('course.createdAt', 'DESC')
            ->addOrderBy('course.id', 'DESC');

        if ($category !== null) {
            $queryBuilder
                ->andWhere('course.category = :selectedCategory')
                ->setParameter('selectedCategory', $category);
        }

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $queryBuilder->getQuery(),
            Window::fromPageNumberAndSize($page, $limit)
        );
    }
    /**
     * @return WindowPage<Course>
     */
    public function findTrainerPage(
        User $trainer,
        int $page = 1,
        int $limit = 10,
    ): WindowPage {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        $query = $this->createQueryBuilder('course')
            ->addSelect('category', 'level')
            ->join('course.category', 'category')
            ->join('course.level', 'level')
            ->andWhere('course.trainer = :trainer')
            ->setParameter('trainer', $trainer)
            ->orderBy('course.createdAt', 'DESC')
            ->addOrderBy('course.id', 'DESC')
            ->getQuery();

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $query,
            Window::fromPageNumberAndSize($page, $limit)
        );
    }
}
