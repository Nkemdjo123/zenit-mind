<?php

namespace App\Repository;

use App\Entity\Enrollment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\User;
use App\Entity\Course;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;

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

    /**
     * @return WindowPage<Enrollment>
     */
    public function findAdminPage(
        int $page = 1,
        int $limit = 10,
        ?Course $course = null,
    ): WindowPage {
        $queryBuilder = $this->createQueryBuilder('enrollment')
            ->addSelect('learner', 'course')
            ->join('enrollment.learner', 'learner')
            ->join('enrollment.course', 'course')
            ->orderBy('enrollment.createdAt', 'DESC')
            ->addOrderBy('enrollment.id', 'DESC');

        if ($course !== null) {
            $queryBuilder
                ->andWhere('enrollment.course = :selectedCourse')
                ->setParameter('selectedCourse', $course);
        }

        return (new OffsetPaginator(fetchJoinCollection: false))->paginate(
            $queryBuilder->getQuery(),
            Window::fromPageNumberAndSize(
                max(1, $page),
                max(1, $limit)
            )
        );
    }

    /**
     * @param list<int> $courseIds
     * @return array<int, int>
     */
    public function countByCourseIds(array $courseIds): array
    {
        if ($courseIds === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('enrollment')
            ->select(
                'IDENTITY(enrollment.course) AS courseId',
                'COUNT(enrollment.id) AS enrollmentCount'
            )
            ->andWhere('enrollment.course IN (:courseIds)')
            ->setParameter('courseIds', $courseIds)
            ->groupBy('enrollment.course')
            ->getQuery()
            ->getScalarResult();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['courseId']] = (int) $row['enrollmentCount'];
        }

        return $counts;
    }
}
