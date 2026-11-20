<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     courseCount: int|string
     * }>
     */
    public function findAdminRows(): array
    {
        return $this->createQueryBuilder('category')
            ->select(
                'category.id AS id',
                'category.name AS name',
                'category.slug AS slug',
                'COUNT(course.id) AS courseCount'
            )
            ->leftJoin('category.courses', 'course')
            ->groupBy('category.id')
            ->addGroupBy('category.name')
            ->addGroupBy('category.slug')
            ->orderBy('category.name', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

}
