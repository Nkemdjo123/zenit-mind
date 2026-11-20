<?php

namespace App\Repository;

use App\Entity\Level;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Level>
 */
class LevelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Level::class);
    }

    /**
     * @return array<array{
     *     id: int,
     *     name: string,
     *     prerequisite: string,
     *     courseCount: int|string
     * }>
     */
    public function findAdminRows(): array
    {
        return $this->createQueryBuilder('level')
            ->select(
                'level.id AS id',
                'level.name AS name',
                'level.prerequisite AS prerequisite',
                'COUNT(course.id) AS courseCount'
            )
            ->leftJoin('level.courses', 'course')
            ->groupBy('level.id')
            ->addGroupBy('level.name')
            ->addGroupBy('level.prerequisite')
            ->orderBy('level.name', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

//    /**
//     * @return Level[] Returns an array of Level objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('l.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Level
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
