<?php

namespace App\Repository;

use App\Entity\Enrollment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\User;
use App\Entity\Course;

/**
 * @extends ServiceEntityRepository<Enrollment>
 */
class EnrollmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Enrollment::class);
    }

    /**
     * @return Enrollment[]
     */
    public function findForLearner(User $learner): array
    {
        return $this->createQueryBuilder('enrollment')
            ->addSelect('course', 'category', 'level')
            ->join('enrollment.course', 'course')
            ->join('course.category', 'category')
            ->join('course.level', 'level')
            ->andWhere('enrollment.learner = :learner')
            ->setParameter('learner', $learner)
            ->orderBy('enrollment.createdAt', 'DESC')
            ->addOrderBy('enrollment.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Enrollment[]
     */
    public function findForCourse(Course $course): array
    {
        return $this->createQueryBuilder('enrollment')
            ->addSelect('learner')
            ->join('enrollment.learner', 'learner')
            ->andWhere('enrollment.course = :course')
            ->setParameter('course', $course)
            ->orderBy('learner.lastName', 'ASC')
            ->addOrderBy('learner.firstName', 'ASC')
            ->addOrderBy('enrollment.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
