<?php

namespace App\Repository;

use App\Entity\User;
use App\Enum\StatutUser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<User> */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    public function findOneByResetTokenHash(string $hash): ?User
    {
        return $this->findOneBy(['tokenReinitialisation' => $hash]);
    }

    /** @return User[] */
    public function findAdmins(): array
    {
        return array_values(array_filter(
            $this->findBy(['isDeleted' => false]),
            static fn (User $u) => $u->isAdmin(),
        ));
    }

    public function adminSearchQuery(?string $q, ?string $role, ?StatutUser $statut): QueryBuilder
    {
        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.etablissement', 'e')->addSelect('e')
            ->andWhere('u.isDeleted = false')
            ->orderBy('u.createdAt', 'DESC');

        if ($q) {
            $qb->andWhere('u.email LIKE :q OR u.nom LIKE :q OR e.nom LIKE :q')->setParameter('q', '%'.$q.'%');
        }
        if ($role) {
            // roles est stocké en JSON : recherche textuelle du rôle
            $qb->andWhere('u.roles LIKE :role')->setParameter('role', '%"'.$role.'"%');
        }
        if ($statut) {
            $qb->andWhere('u.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb;
    }
}
