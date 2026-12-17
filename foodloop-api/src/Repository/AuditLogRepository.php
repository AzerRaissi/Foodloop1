<?php

namespace App\Repository;

use App\Entity\AuditLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<AuditLog> */
class AuditLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLog::class);
    }

    public function adminQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('l')
            ->leftJoin('l.acteur', 'u')->addSelect('u')
            ->orderBy('l.createdAt', 'DESC');
    }
}
