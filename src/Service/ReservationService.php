<?php

namespace App\Service;

use App\Entity\Offre;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutOffre;
use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ReservationService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sans O/0/I/1

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReservationRepository $reservations,
        private readonly NotificationService $notifications,
        private readonly FraisService $frais,
        #[Autowire('%app.annulation_delai_minutes%')] private readonly int $delaiAnnulationMin,
        #[Autowire('%app.rappel_minutes%')] private readonly int $rappelMin,
    ) {
    }

    /**
     * F3.4 – RG1, RG2, RG4. Verrou pessimiste Doctrine pour éviter les doubles réservations.
     */
    public function reserver(User $user, int $offreId): Reservation
    {
        if (!$user->isAssociation() && !$user->isClient()) {
            throw new AccessDeniedHttpException('Seuls les associations et les clients peuvent réserver.');
        }
        // RG4 : association validée par l'administrateur
        if ($user->isAssociation() && !$user->isActif()) {
            throw new AccessDeniedHttpException('Votre association doit être validée par l\'administrateur avant de réserver.');
        }
        if (!$user->isActif()) {
            throw new AccessDeniedHttpException('Compte inactif.');
        }

        $reservation = $this->em->wrapInTransaction(function () use ($user, $offreId): Reservation {
            /** @var Offre|null $offre */
            $offre = $this->em->find(Offre::class, $offreId, LockMode::PESSIMISTIC_WRITE);
            if (!$offre || $offre->isDeleted()) {
                throw new NotFoundHttpException('Offre introuvable.');
            }
            if ($offre->isReserveeAuxAssociations() && !$user->isAssociation()) {
                throw new AccessDeniedHttpException('Cette offre est réservée aux associations.');
            }
            if (!$offre->estReservable()) { // RG1 + RG2
                throw new ConflictHttpException('Cette offre n\'est plus disponible.');
            }

            $net = $offre->montantTotal();
            $fraisFoodloop = $this->frais->fraisSur($net);
            $r = (new Reservation())
                ->setOffre($offre)
                ->setBeneficiaire($user)
                ->setQuantite($offre->getQuantite())
                ->setMontant(round($net + $fraisFoodloop, 2)) // ce que paie le bénéficiaire (prix + frais)
                ->setFraisFoodloop($fraisFoodloop)
                ->setCodeRetrait($this->genererCodeUnique());
            $offre->setStatut(StatutOffre::RESERVEE);
            $this->em->persist($r);

            return $r;
        });

        $this->notifications->reservationEffectuee($reservation);

        return $reservation;
    }

    /** F3.6 – annulation avant le délai limite ; l'offre repasse en ligne. */
    public function annuler(User $user, Reservation $reservation): Reservation
    {
        if ($reservation->getBeneficiaire() !== $user) {
            throw new AccessDeniedHttpException();
        }

        $this->em->wrapInTransaction(function () use ($reservation): void {
            $this->em->refresh($reservation, LockMode::PESSIMISTIC_WRITE);
            if (!$reservation->estActive()) {
                throw new ConflictHttpException('Cette réservation ne peut plus être annulée.');
            }
            $offre = $reservation->getOffre();
            $limite = $offre->getDebutCreneau()->modify("-{$this->delaiAnnulationMin} minutes");
            if (new \DateTimeImmutable() > $limite) {
                throw new UnprocessableEntityHttpException(\sprintf('L\'annulation n\'est possible que jusqu\'à %d minutes avant le début du créneau.', $this->delaiAnnulationMin));
            }

            $reservation->annuler();
            $offre->setStatut($offre->estExpiree() ? StatutOffre::EXPIREE : StatutOffre::DISPONIBLE);
        });

        $this->notifications->reservationAnnulee($reservation);

        return $reservation;
    }

    /** F4.2 / F4.3 / F4.4 / RG8 – validation du retrait par le donateur. */
    public function validerRetrait(User $donateur, string $code): Reservation
    {
        $etab = $donateur->getEtablissement();
        if (!$etab || !$donateur->isRestaurant()) {
            throw new AccessDeniedHttpException();
        }
        // Accepte : code à 8 caractères, contenu du QR (URL /r/<jeton> ou jeton seul) ou ancien format foodloop:retrait:CODE.
        $saisie = trim($code);
        $token = null;
        if (preg_match('~/r/([a-f0-9]{32})~i', $saisie, $m) || preg_match('~^([a-f0-9]{32})$~i', $saisie, $m)) {
            $token = strtolower($m[1]);
        } else {
            $code = strtoupper(trim(str_replace('foodloop:retrait:', '', $saisie)));
        }

        return $this->em->wrapInTransaction(function () use ($etab, $code, $token): Reservation {
            $r = $token
                ? $this->reservations->findActiveParQrTokenEtEtablissement($token, $etab)
                : $this->reservations->findActiveParCodeEtEtablissement($code, $etab);
            if (!$r) {
                throw new NotFoundHttpException('Code invalide, déjà utilisé ou ne correspondant pas à votre établissement.');
            }
            $this->em->refresh($r, LockMode::PESSIMISTIC_WRITE);
            if (!$r->estActive()) {
                throw new ConflictHttpException('Ce code a déjà été utilisé.'); // RG8 : usage unique
            }
            if (new \DateTimeImmutable() > $r->getOffre()->getFinCreneau()) {
                throw new UnprocessableEntityHttpException('Le créneau de retrait est terminé.');
            }

            $r->validerRetrait();
            $r->getOffre()->setStatut(StatutOffre::TERMINEE);

            return $r;
        });
    }

    /** RG5 / F4.5 – annule automatiquement les réservations non retirées. */
    public function libererNonRetirees(): int
    {
        $liste = $this->reservations->findNonRetirees(new \DateTimeImmutable());
        foreach ($liste as $r) {
            $r->setStatut(StatutReservation::NON_RETIREE);
            $r->getOffre()->setStatut(StatutOffre::EXPIREE);
        }
        $this->em->flush();

        return \count($liste);
    }

    /** Rappels avant le créneau (email + notification interne). */
    public function envoyerRappels(): int
    {
        $now = new \DateTimeImmutable();
        $liste = $this->reservations->findARappeler($now, $now->modify("+{$this->rappelMin} minutes"));
        foreach ($liste as $r) {
            $r->setRappelEnvoye(true);
            $this->em->flush();
            $this->notifications->rappel($r);
        }

        return \count($liste);
    }

    private function genererCodeUnique(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; ++$i) {
                $code .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
            }
        } while ($this->reservations->codeExiste($code));

        return $code;
    }
}
