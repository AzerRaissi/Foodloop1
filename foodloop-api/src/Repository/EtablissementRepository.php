<?php

namespace App\Repository;

use App\Entity\Etablissement;
use App\Enum\StatutUser;
use App\Enum\TypeEtablissement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Etablissement> */
class EtablissementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Etablissement::class);
    }

    /**
     * Associations validées situées dans un rayon donné (boîte englobante en SQL,
     * distance exacte calculée en PHP).
     *
     * @return Etablissement[]
     */
    public function findAssociationsActivesProches(float $lat, float $lng, float $rayonKm): array
    {
        $dLat = $rayonKm / 111.0;
        $dLng = $rayonKm / (111.0 * max(cos(deg2rad($lat)), 0.01));

        $candidats = $this->createQueryBuilder('e')
            ->join('e.user', 'u')->addSelect('u')
            ->andWhere('e.type = :type')->setParameter('type', TypeEtablissement::ASSOCIATION)
            ->andWhere('u.statut = :statut')->setParameter('statut', StatutUser::ACTIF)
            ->andWhere('u.isDeleted = false')
            ->andWhere('e.latitude BETWEEN :latMin AND :latMax')
            ->andWhere('e.longitude BETWEEN :lngMin AND :lngMax')
            ->setParameter('latMin', $lat - $dLat)->setParameter('latMax', $lat + $dLat)
            ->setParameter('lngMin', $lng - $dLng)->setParameter('lngMax', $lng + $dLng)
            ->getQuery()->getResult();

        return array_values(array_filter(
            $candidats,
            static fn (Etablissement $e) => ($e->distanceDe($lat, $lng) ?? \INF) <= $rayonKm,
        ));
    }
}
