<?php

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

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
     * @return Comment[]
     */
    public function findAllEnabled(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.isDisabled = false OR c.isDisabled IS NULL')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Comment[]
     */
    public function getByAuthorWithFilter(User $user, bool $includeDisabled = false): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.author = :user')
            ->setParameter('user', $user);

        if (!$includeDisabled) {
            $qb->andWhere('c.isDisabled = false');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Comment[]
     */
    public function getByProjectWithFilters(Project $project, bool $includeDisabled = false, ?int $authorId = null, int $limit = 10, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.project = :project')
            ->setParameter('project', $project)
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        if (!$includeDisabled) {
            $qb->andWhere('c.isDisabled = false');
        }

        if ($authorId !== null) {
            $qb->andWhere('c.author = :authorId')
            ->setParameter('authorId', $authorId);
        }

        return $qb->getQuery()->getResult();
    }

    public function countByProjectWithFilters(Project $project, bool $includeDisabled = false, ?int $authorId = null): int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.project = :project')
            ->setParameter('project', $project);

        if (!$includeDisabled) {
            $qb->andWhere('c.isDisabled = false');
        }

        if ($authorId !== null) {
            $qb->andWhere('c.author = :authorId')
            ->setParameter('authorId', $authorId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }



}
