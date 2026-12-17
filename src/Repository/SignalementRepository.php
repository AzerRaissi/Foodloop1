<?php

namespace App\Repository;

use App\Entity\Signalement;
use App\Enum\StatutSignalement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Signalement> */
class SignalementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Signalement::class);
    }

    public function adminQuery(?StatutSignalement $statut): QueryBuilder
    {
        $qb = $this->createQueryBuilder('s')
            ->join('s.offre', 'o')->addSelect('o')
            ->join('s.auteur', 'a')->addSelect('a')
            ->orderBy('s.createdAt', 'DESC');
        if ($statut) {
            $qb->andWhere('s.statut = :st')->setParameter('st', $statut);
        }

        return $qb;
    }
}
