<?php

namespace App\Repository;

use App\Entity\Avis;
use App\Entity\Etablissement;
use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Avis> */
class AvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Avis::class);
    }

    public function parEtablissementQuery(Etablissement $etab): QueryBuilder
    {
        return $this->createQueryBuilder('a')
            ->join('a.auteur', 'u')->addSelect('u')
            ->andWhere('a.etablissement = :e')->andWhere('a.isDeleted = false')
            ->setParameter('e', $etab)
            ->orderBy('a.createdAt', 'DESC');
    }

    public function existePourReservation(Reservation $r): bool
    {
        return null !== $this->findOneBy(['reservation' => $r]);
    }

    /** @return array{moyenne: ?float, total: int} */
    public function resume(Etablissement $etab): array
    {
        $row = $this->createQueryBuilder('a')
            ->select('AVG(a.note) AS moyenne, COUNT(a.id) AS total')
            ->andWhere('a.etablissement = :e')->andWhere('a.isDeleted = false')
            ->setParameter('e', $etab)
            ->getQuery()->getSingleResult();

        return [
            'moyenne' => null !== $row['moyenne'] ? round((float) $row['moyenne'], 2) : null,
            'total' => (int) $row['total'],
        ];
    }
}
