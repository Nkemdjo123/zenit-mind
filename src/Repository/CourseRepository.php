<?php

namespace App\Repository;

use App\Entity\Course;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\Paginator;
use App\Entity\Category;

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
 * @return Paginator<Course>
 */
public function findPublishedPage(
    int $page,
    int $limit,
    ?Category $category = null,
): Paginator {
    $queryBuilder = $this->createQueryBuilder('course')
        ->addSelect('category', 'level')
        ->join('course.category', 'category')
        ->join('course.level', 'level')
        ->andWhere('course.isPublished = :published')
        ->setParameter('published', true)
        ->orderBy('course.createdAt', 'DESC')
        ->addOrderBy('course.id', 'DESC')
        ->setFirstResult(($page - 1) * $limit)
        ->setMaxResults($limit);

    if ($category !== null) {
        $queryBuilder
            ->andWhere('course.category = :selectedCategory')
            ->setParameter('selectedCategory', $category);
    }

    return new Paginator($queryBuilder->getQuery(), false);
}

//    /**
//     * @return Course[] Returns an array of Course objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('c.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Course
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
