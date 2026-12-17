<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Notification> */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function queryForUser(User $user, bool $nonLuesSeulement = false): QueryBuilder
    {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('n.user = :u')->setParameter('u', $user)
            ->orderBy('n.createdAt', 'DESC');
        if ($nonLuesSeulement) {
            $qb->andWhere('n.isRead = false');
        }

        return $qb;
    }

    public function countNonLues(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->andWhere('n.user = :u AND n.isRead = false')->setParameter('u', $user)
            ->getQuery()->getSingleScalarResult();
    }

    public function marquerToutesLues(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->update()->set('n.isRead', 'true')
            ->andWhere('n.user = :u AND n.isRead = false')->setParameter('u', $user)
            ->getQuery()->execute();
    }
}
