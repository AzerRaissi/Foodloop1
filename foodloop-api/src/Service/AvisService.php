<?php

namespace App\Service;

use App\Dto\AvisDto;
use App\Entity\Avis;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutReservation;
use App\Repository\AvisRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Règle : seul le bénéficiaire d'un retrait validé peut noter, une seule fois par réservation. */
class AvisService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AvisRepository $avis,
    ) {
    }

    public function noter(User $user, Reservation $reservation, AvisDto $dto): Avis
    {
        if ($reservation->getBeneficiaire() !== $user) {
            throw new AccessDeniedHttpException('Vous ne pouvez noter que vos propres retraits.');
        }
        if (StatutReservation::RECUPEREE !== $reservation->getStatut()) {
            throw new ConflictHttpException('Vous pourrez noter ce commerçant une fois le retrait validé.');
        }
        if ($this->avis->existePourReservation($reservation)) {
            throw new ConflictHttpException('Vous avez déjà donné votre avis pour cette réservation.');
        }

        $avis = (new Avis())
            ->setReservation($reservation)
            ->setEtablissement($reservation->getOffre()->getEtablissement())
            ->setAuteur($user)
            ->setNote((int) $dto->note)
            ->setCommentaire($dto->commentaire ? trim($dto->commentaire) : null);
        $this->em->persist($avis);
        $this->em->flush();

        return $avis;
    }
}
