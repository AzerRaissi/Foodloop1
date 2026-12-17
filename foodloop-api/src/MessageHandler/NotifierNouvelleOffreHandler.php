<?php

namespace App\MessageHandler;

use App\Enum\TypeNotification;
use App\Message\NotifierNouvelleOffreMessage;
use App\Repository\EtablissementRepository;
use App\Repository\FavoriRepository;
use App\Repository\OffreRepository;
use App\Service\NotificationService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Notifie les associations validées de la zone de l'offre, puis les abonnés (favoris) du commerçant. */
#[AsMessageHandler]
final class NotifierNouvelleOffreHandler
{
    public function __construct(
        private readonly OffreRepository $offres,
        private readonly EtablissementRepository $etablissements,
        private readonly FavoriRepository $favoris,
        private readonly NotificationService $notifications,
        #[Autowire('%app.notification_rayon_km%')] private readonly float $rayonKm,
    ) {
    }

    public function __invoke(NotifierNouvelleOffreMessage $m): void
    {
        $offre = $this->offres->find($m->offreId);
        $etab = $offre?->getEtablissement();
        if (!$offre || !$etab || !$etab->aUnePosition() || !$offre->estReservable()) {
            return;
        }

        $prix = 'DON' === $offre->getType()->value ? 'gratuit' : number_format($offre->getPrix(), 2).' TND';
        $dejaNotifies = [$etab->getUser()->getId() => true];

        foreach ($this->etablissements->findAssociationsActivesProches($etab->getLatitude(), $etab->getLongitude(), $this->rayonKm) as $assoc) {
            $user = $assoc->getUser();
            if (isset($dejaNotifies[$user->getId()])) {
                continue;
            }
            $dejaNotifies[$user->getId()] = true;
            $this->notifications->notifier($user, TypeNotification::NOUVELLE_OFFRE, 'Nouvelle offre près de vous',
                \sprintf('%s propose « %s » (%s).', $etab->getNom(), $offre->getTitre(), $prix), ['offreId' => $offre->getId()], email: true);
        }

        // Abonnés : notification même hors zone, sans doublon avec la notification de zone.
        foreach ($this->favoris->abonnes($etab) as $abonne) {
            if (isset($dejaNotifies[$abonne->getId()]) || !$abonne->isActif() || ($offre->isReserveeAuxAssociations() && !$abonne->isAssociation())) {
                continue;
            }
            $dejaNotifies[$abonne->getId()] = true;
            $this->notifications->notifier($abonne, TypeNotification::NOUVELLE_OFFRE, \sprintf('Nouveau chez %s', $etab->getNom()),
                \sprintf('« %s » (%s) vient d\'être publiée par l\'un de vos favoris.', $offre->getTitre(), $prix), ['offreId' => $offre->getId()]);
        }
    }
}
