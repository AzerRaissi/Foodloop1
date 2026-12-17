<?php

namespace App\MessageHandler;

use App\Message\TraiterTachesPlanifieesMessage;
use App\Service\OffreService;
use App\Service\ReservationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Tâches planifiées (cahier §4.4 F4.5, RG5, RG6, §4.5) :
 *  - annule les réservations non retirées après le créneau,
 *  - expire les offres dont la date limite est dépassée,
 *  - envoie les rappels de retrait,
 *  - alerte les donateurs dont l'offre expire sans réservation.
 */
#[AsMessageHandler]
final class TraiterTachesPlanifieesHandler
{
    public function __construct(
        private readonly OffreService $offres,
        private readonly ReservationService $reservations,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(TraiterTachesPlanifieesMessage $m): void
    {
        $nonRetirees = $this->reservations->libererNonRetirees();
        $expirees = $this->offres->expirerOffres();
        $rappels = $this->reservations->envoyerRappels();
        $alertes = $this->offres->alerterOffresProchesExpiration();

        if ($nonRetirees || $expirees || $rappels || $alertes) {
            $this->logger->info('Scheduler FoodLoop', compact('nonRetirees', 'expirees', 'rappels', 'alertes'));
        }
    }
}
