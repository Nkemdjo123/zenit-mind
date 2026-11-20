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

//    /**
//     * @return Comment[] Returns an array of Comment objects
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

//    public function findOneBySomeField($value): ?Comment
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
