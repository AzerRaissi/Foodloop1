<?php

namespace App\Repository;

use App\Entity\Etablissement;
use App\Entity\Favori;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Favori> */
class FavoriRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favori::class);
    }

    public function trouver(User $user, Etablissement $etab): ?Favori
    {
        return $this->findOneBy(['user' => $user, 'etablissement' => $etab]);
    }

    /** @return Favori[] */
    public function parUser(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->join('f.etablissement', 'e')->addSelect('e')
            ->andWhere('f.user = :u')->setParameter('u', $user)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()->getResult();
    }

    /** @return User[] abonnés actifs d'un commerçant */
    public function abonnes(Etablissement $etab): array
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('u')->from(User::class, 'u')
            ->join(Favori::class, 'f', 'WITH', 'f.user = u')
            ->andWhere('f.etablissement = :e')->andWhere('u.isDeleted = false')
            ->setParameter('e', $etab)
            ->getQuery()->getResult();
    }
}
