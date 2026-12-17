<?php

namespace App\Repository;

use App\Entity\Etablissement;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutReservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Reservation> */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    public function codeExiste(string $code): bool
    {
        return null !== $this->findOneBy(['codeRetrait' => $code]);
    }

    /** F3.7 : historique du bénéficiaire. */
    public function findByBeneficiaire(User $user, ?StatutReservation $statut = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.offre', 'o')->addSelect('o')
            ->join('o.etablissement', 'e')->addSelect('e')
            ->andWhere('r.beneficiaire = :u')->setParameter('u', $user)
            ->orderBy('r.dateReservation', 'DESC');
        if ($statut) {
            $qb->andWhere('r.statut = :s')->setParameter('s', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    /** Réservations reçues par un établissement donateur. */
    public function findByEtablissement(Etablissement $etab, ?StatutReservation $statut = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.offre', 'o')->addSelect('o')
            ->join('r.beneficiaire', 'b')->addSelect('b')
            ->andWhere('o.etablissement = :e')->setParameter('e', $etab)
            ->orderBy('r.dateReservation', 'DESC');
        if ($statut) {
            $qb->andWhere('r.statut = :s')->setParameter('s', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    /** F4.2 : réservation ACTIVE d'un code pour un établissement donné. */
    public function findActiveParCodeEtEtablissement(string $code, Etablissement $etab): ?Reservation
    {
        return $this->createQueryBuilder('r')
            ->join('r.offre', 'o')->addSelect('o')
            ->andWhere('r.codeRetrait = :c')->setParameter('c', strtoupper(trim($code)))
            ->andWhere('o.etablissement = :e')->setParameter('e', $etab)
            ->andWhere('r.statut = :s')->setParameter('s', StatutReservation::ACTIVE)
            ->getQuery()->getOneOrNullResult();
    }

    /** Retrait par QR code : réservation ACTIVE d'un jeton opaque pour un établissement donné. */
    public function findActiveParQrTokenEtEtablissement(string $token, Etablissement $etab): ?Reservation
    {
        return $this->createQueryBuilder('r')
            ->join('r.offre', 'o')->addSelect('o')
            ->andWhere('r.qrToken = :t')->setParameter('t', strtolower(trim($token)))
            ->andWhere('o.etablissement = :e')->setParameter('e', $etab)
            ->andWhere('r.statut = :s')->setParameter('s', StatutReservation::ACTIVE)
            ->getQuery()->getOneOrNullResult();
    }

    /** Consultation administrateur : filtre texte (offre, établissement, bénéficiaire, ids) et statut. */
    public function adminQuery(?string $q, ?StatutReservation $statut): \Doctrine\ORM\QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.offre', 'o')->addSelect('o')
            ->join('o.etablissement', 'e')->addSelect('e')
            ->join('r.beneficiaire', 'b')->addSelect('b')
            ->orderBy('r.dateReservation', 'DESC');
        if ($q = trim((string) $q)) {
            $qb->andWhere('o.titre LIKE :q OR e.nom LIKE :q OR b.nom LIKE :q OR b.email LIKE :q OR o.id = :id OR r.id = :id')
                ->setParameter('q', '%'.$q.'%')->setParameter('id', ctype_digit($q) ? (int) $q : 0);
        }
        if ($statut) {
            $qb->andWhere('r.statut = :s')->setParameter('s', $statut);
        }

        return $qb;
    }

    /** RG5 : réservations ACTIVES dont le créneau est terminé. */
    public function findNonRetirees(\DateTimeImmutable $now): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.offre', 'o')->addSelect('o')
            ->andWhere('r.statut = :s')->setParameter('s', StatutReservation::ACTIVE)
            ->andWhere('o.finCreneau < :now')->setParameter('now', $now)
            ->getQuery()->getResult();
    }

    /** Réservations ACTIVES dont le créneau commence bientôt (rappel). */
    public function findARappeler(\DateTimeImmutable $now, \DateTimeImmutable $limite): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.offre', 'o')->addSelect('o')
            ->join('r.beneficiaire', 'b')->addSelect('b')
            ->andWhere('r.statut = :s')->setParameter('s', StatutReservation::ACTIVE)
            ->andWhere('r.rappelEnvoye = false')
            ->andWhere('o.debutCreneau <= :limite AND o.finCreneau > :now')
            ->setParameter('now', $now)->setParameter('limite', $limite)
            ->getQuery()->getResult();
    }
}
