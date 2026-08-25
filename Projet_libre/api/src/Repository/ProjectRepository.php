<?php

namespace App\Repository;

use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @return Project[]
     */
    public function findAllEnabled(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isDisabled = false OR p.isDisabled IS NULL')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Project[]
     */
    public function findByOwnerWithFilter(User $user, bool $includeDisabled = false): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.owner = :user')
            ->setParameter('user', $user);

        if (!$includeDisabled) {
            $qb->andWhere('p.isDisabled = false');
        }

        return $qb->getQuery()->getResult();
    }
}
