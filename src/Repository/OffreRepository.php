<?php

namespace App\Repository;

use App\Entity\Etablissement;
use App\Entity\Offre;
use App\Enum\CategorieOffre;
use App\Enum\StatutOffre;
use App\Enum\TypeOffre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Offre> */
class OffreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offre::class);
    }

    /**
     * Catalogue : offres DISPONIBLES et non expirées (F3.1) avec filtres (F3.2).
     * Le filtre « distance » est appliqué par le contrôleur (boîte englobante ici).
     *
     * @param array{q?:?string, categorie?:?CategorieOffre, type?:?TypeOffre, prixMax?:?float,
     *              creneauDebut?:?\DateTimeImmutable, creneauFin?:?\DateTimeImmutable,
     *              associationsSeulement?:bool, lat?:?float, lng?:?float, rayon?:?float} $f
     */
    public function catalogueQuery(array $f, bool $inclureReserveesAssociations): QueryBuilder
    {
        $qb = $this->createQueryBuilder('o')
            ->join('o.etablissement', 'e')->addSelect('e')
            ->andWhere('o.statut = :statut')->setParameter('statut', StatutOffre::DISPONIBLE)
            ->andWhere('o.dateExpiration > :now')->setParameter('now', new \DateTimeImmutable())
            ->andWhere('o.isDeleted = false')
            ->orderBy('o.debutCreneau', 'ASC');

        if (!$inclureReserveesAssociations) {
            $qb->andWhere('o.reserveeAuxAssociations = false');
        }
        if (!empty($f['q'])) {
            $qb->andWhere('o.titre LIKE :q OR o.description LIKE :q OR e.nom LIKE :q')
                ->setParameter('q', '%'.$f['q'].'%');
        }
        if (!empty($f['categorie'])) {
            $qb->andWhere('o.categorie = :cat')->setParameter('cat', $f['categorie']);
        }
        if (!empty($f['type'])) {
            $qb->andWhere('o.type = :type')->setParameter('type', $f['type']);
        }
        if (isset($f['prixMax'])) {
            $qb->andWhere('o.prix <= :prixMax')->setParameter('prixMax', $f['prixMax']);
        }
        if (!empty($f['creneauDebut'])) {
            $qb->andWhere('o.finCreneau >= :cd')->setParameter('cd', $f['creneauDebut']);
        }
        if (!empty($f['creneauFin'])) {
            $qb->andWhere('o.debutCreneau <= :cf')->setParameter('cf', $f['creneauFin']);
        }
        if (isset($f['lat'], $f['lng'], $f['rayon'])) {
            $dLat = $f['rayon'] / 111.0;
            $dLng = $f['rayon'] / (111.0 * max(cos(deg2rad($f['lat'])), 0.01));
            $qb->andWhere('e.latitude BETWEEN :latMin AND :latMax AND e.longitude BETWEEN :lngMin AND :lngMax')
                ->setParameter('latMin', $f['lat'] - $dLat)->setParameter('latMax', $f['lat'] + $dLat)
                ->setParameter('lngMin', $f['lng'] - $dLng)->setParameter('lngMax', $f['lng'] + $dLng);
        }

        return $qb;
    }

    /** @return Offre[] */
    public function findByEtablissement(Etablissement $etab, ?StatutOffre $statut = null): array
    {
        $qb = $this->createQueryBuilder('o')
            ->andWhere('o.etablissement = :e')->setParameter('e', $etab)
            ->andWhere('o.isDeleted = false')
            ->orderBy('o.createdAt', 'DESC');
        if ($statut) {
            $qb->andWhere('o.statut = :s')->setParameter('s', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    /** RG6 : offres DISPONIBLES dont la date limite est dépassée. */
    public function findAExpirer(\DateTimeImmutable $now): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.statut = :s')->setParameter('s', StatutOffre::DISPONIBLE)
            ->andWhere('o.dateExpiration <= :now')->setParameter('now', $now)
            ->getQuery()->getResult();
    }

    /** Offres DISPONIBLES qui expirent bientôt sans réservation (alerte au donateur). */
    public function findProchesExpiration(\DateTimeImmutable $now, \DateTimeImmutable $limite): array
    {
        return $this->createQueryBuilder('o')
            ->join('o.etablissement', 'e')->addSelect('e')
            ->andWhere('o.statut = :s')->setParameter('s', StatutOffre::DISPONIBLE)
            ->andWhere('o.alerteExpirationEnvoyee = false')
            ->andWhere('o.dateExpiration > :now AND o.dateExpiration <= :limite')
            ->setParameter('now', $now)->setParameter('limite', $limite)
            ->getQuery()->getResult();
    }

    public function adminQuery(?StatutOffre $statut, ?string $q): QueryBuilder
    {
        $qb = $this->createQueryBuilder('o')
            ->join('o.etablissement', 'e')->addSelect('e')
            ->andWhere('o.isDeleted = false')
            ->orderBy('o.createdAt', 'DESC');
        if ($statut) {
            $qb->andWhere('o.statut = :s')->setParameter('s', $statut);
        }
        if ($q) {
            $qb->andWhere('o.titre LIKE :q OR e.nom LIKE :q')->setParameter('q', '%'.$q.'%');
        }

        return $qb;
    }
}
