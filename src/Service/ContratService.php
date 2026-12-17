<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Contrat d'utilisation FoodLoop, adapté au profil (donateur, association, client). */
class ContratService
{
    public const VERSION = '1.0';

    public function __construct(
        private readonly FraisService $frais,
        #[Autowire('%app.annulation_delai_minutes%')] private readonly int $delaiAnnulationMin,
    ) {
    }

    /** @return array<string, mixed> */
    public function pour(User $u): array
    {
        $profil = $u->isRestaurant() ? 'donateur' : ($u->isAssociation() ? 'association' : 'client');
        $pct = rtrim(rtrim(number_format($this->frais->pourcentage(), 2, ',', ''), '0'), ',');

        $clauses = [
            ['titre' => 'Objet', 'texte' => 'FoodLoop met en relation des commerçants qui ont des surplus alimentaires avec des associations et des particuliers, afin de réduire le gaspillage.'],
            ['titre' => 'Retrait', 'texte' => 'Chaque réservation donne lieu à un code de retrait et à un QR code à usage unique, à présenter au commerçant pendant le créneau indiqué.'],
        ];
        $clauses = array_merge($clauses, match ($profil) {
            'donateur' => [
                ['titre' => 'Qualité et sécurité alimentaire', 'texte' => 'Le commerçant garantit que les denrées proposées sont propres à la consommation, correctement décrites (allergènes inclus) et conformes à la réglementation.'],
                ['titre' => 'Créneaux', 'texte' => 'Le commerçant s\'engage à remettre les denrées pendant le créneau publié.'],
                ['titre' => 'Frais de service FoodLoop', 'texte' => "Les dons sont gratuits. Sur les ventes, FoodLoop applique des frais de service de {$pct} % du montant, payés par l'acheteur en plus du prix saisi : le commerçant reçoit l'intégralité du prix qu'il a fixé."],
            ],
            'association' => [
                ['titre' => 'Usage non lucratif', 'texte' => 'L\'association s\'engage à utiliser les denrées pour ses bénéficiaires, sans les revendre.'],
                ['titre' => 'Validation', 'texte' => 'Le compte doit être validé par l\'administrateur avant toute réservation.'],
                ['titre' => 'Frais de service FoodLoop', 'texte' => "Les dons sont gratuits. Pour les ventes, des frais de service de {$pct} % sont ajoutés au prix affiché."],
            ],
            default => [
                ['titre' => 'Achat de paniers', 'texte' => "Le prix affiché inclut les frais de service FoodLoop ({$pct} % du prix du commerçant), détaillés avant la réservation."],
                ['titre' => 'Annulation', 'texte' => "La réservation peut être annulée jusqu'à {$this->delaiAnnulationMin} minutes avant le début du créneau."],
            ],
        });
        $clauses[] = ['titre' => 'Données personnelles', 'texte' => 'Les données sont traitées conformément au RGPD ; l\'utilisateur peut les exporter ou supprimer son compte à tout moment.'];
        $clauses[] = ['titre' => 'Signalements et résiliation', 'texte' => 'Une offre non conforme peut être signalée ; FoodLoop peut suspendre un compte en cas de manquement.'];

        return [
            'version' => self::VERSION,
            'profil' => $profil,
            'titre' => 'Contrat d\'utilisation FoodLoop',
            'parties' => ['FoodLoop', $u->getNom()],
            'clauses' => $clauses,
            'accepteLe' => $u->getContratAccepteLe()?->format(\DATE_ATOM),
            'aJour' => self::VERSION === $u->getContratVersion(),
        ];
    }
}
