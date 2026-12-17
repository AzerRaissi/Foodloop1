<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Offre;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\TypeNotification;
use App\Message\NotifierNouvelleOffreMessage;
use App\Message\SendNotificationMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Crée la notification interne puis délègue l'envoi (email / push) à Messenger
 * pour ne pas ralentir l'application (§4.5).
 */
class NotificationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function notifier(
        User $destinataire,
        TypeNotification $type,
        string $titre,
        string $message,
        array $data = [],
        bool $email = false,
        bool $push = true,
    ): Notification {
        $n = (new Notification())
            ->setUser($destinataire)
            ->setType($type)
            ->setTitre($titre)
            ->setMessage($message)
            ->setData($data);
        $this->em->persist($n);
        $this->em->flush();

        $this->bus->dispatch(new SendNotificationMessage($n->getId(), $email, $push));

        return $n;
    }

    public function nouvelleOffre(Offre $offre): void
    {
        $this->bus->dispatch(new NotifierNouvelleOffreMessage($offre->getId()));
    }

    /** Réservation effectuée → donateur ; confirmation + code → bénéficiaire. */
    public function reservationEffectuee(Reservation $r): void
    {
        $offre = $r->getOffre();
        $donateur = $offre->getEtablissement()->getUser();

        $this->notifier(
            $donateur,
            TypeNotification::RESERVATION,
            'Nouvelle réservation',
            \sprintf('« %s » a été réservée par %s.', $offre->getTitre(), $r->getBeneficiaire()->getNom()),
            ['offreId' => $offre->getId(), 'reservationId' => $r->getId()],
            email: true,
        );

        $this->notifier(
            $r->getBeneficiaire(),
            TypeNotification::CONFIRMATION,
            'Réservation confirmée',
            \sprintf(
                'Votre code de retrait pour « %s » : %s. Créneau : %s – %s.',
                $offre->getTitre(),
                $r->getCodeRetrait(),
                $offre->getDebutCreneau()->format('d/m H:i'),
                $offre->getFinCreneau()->format('H:i'),
            ),
            ['offreId' => $offre->getId(), 'reservationId' => $r->getId(), 'codeRetrait' => $r->getCodeRetrait()],
            email: true,
        );
    }

    public function reservationAnnulee(Reservation $r): void
    {
        $offre = $r->getOffre();
        $this->notifier(
            $offre->getEtablissement()->getUser(),
            TypeNotification::RESERVATION,
            'Réservation annulée',
            \sprintf('La réservation de « %s » a été annulée, l\'offre est de nouveau en ligne.', $offre->getTitre()),
            ['offreId' => $offre->getId(), 'reservationId' => $r->getId()],
        );
    }

    public function rappel(Reservation $r): void
    {
        $offre = $r->getOffre();
        $this->notifier(
            $r->getBeneficiaire(),
            TypeNotification::RAPPEL,
            'Rappel de retrait',
            \sprintf(
                'N\'oubliez pas de récupérer « %s » entre %s et %s (code %s).',
                $offre->getTitre(),
                $offre->getDebutCreneau()->format('H:i'),
                $offre->getFinCreneau()->format('H:i'),
                $r->getCodeRetrait(),
            ),
            ['offreId' => $offre->getId(), 'reservationId' => $r->getId()],
            email: true,
        );
    }

    public function offreProcheExpiration(Offre $offre): void
    {
        $this->notifier(
            $offre->getEtablissement()->getUser(),
            TypeNotification::EXPIRATION,
            'Offre bientôt expirée',
            \sprintf('« %s » n\'a pas été réservée et expire le %s.', $offre->getTitre(), $offre->getDateExpiration()->format('d/m à H:i')),
            ['offreId' => $offre->getId()],
            email: true,
        );
    }

    public function compteValide(User $association): void
    {
        $this->notifier($association, TypeNotification::COMPTE, 'Compte validé', 'Votre association a été validée : vous pouvez désormais réserver des offres.', [], email: true);
    }

    public function compteRefuse(User $association): void
    {
        $this->notifier($association, TypeNotification::COMPTE, 'Compte refusé', 'Votre demande d\'inscription a été refusée. Contactez l\'administration pour plus d\'informations.', [], email: true);
    }
}
