<?php

namespace App\Service;

use App\Entity\Etablissement;
use App\Entity\Notification;
use App\Entity\Offre;
use App\Entity\Reservation;
use App\Entity\Signalement;
use App\Entity\User;
use App\Enum\StatutReservation;
use App\Repository\AvisRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/** Transforme les entités en tableaux JSON pour l'application mobile. */
class ApiPresenter
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly FraisService $frais,
        private readonly AvisRepository $avis,
        #[Autowire('%app.annulation_delai_minutes%')] private readonly int $delaiAnnulationMin,
    ) {
    }

    public function user(User $u, bool $avecEtablissement = true): array
    {
        return [
            'id' => $u->getId(),
            'email' => $u->getEmail(),
            'nom' => $u->getNom(),
            'telephone' => $u->getTelephone(),
            'avatar' => $this->url($u->getAvatar()),
            'roles' => $u->getRoles(),
            'statut' => $u->getStatut()->value,
            'consentementRgpd' => $u->isConsentementRgpd(),
            'contrat' => [
                'version' => $u->getContratVersion(),
                'accepteLe' => $this->date($u->getContratAccepteLe()),
                'aJour' => ContratService::VERSION === $u->getContratVersion(),
            ],
            'etablissement' => $avecEtablissement && $u->getEtablissement() ? $this->etablissement($u->getEtablissement(), true) : null,
            'createdAt' => $this->date($u->getCreatedAt()),
            'updatedAt' => $this->date($u->getUpdatedAt()),
        ];
    }

    public function etablissement(Etablissement $e, bool $prive = false): array
    {
        $data = [
            'id' => $e->getId(),
            'nom' => $e->getNom(),
            'type' => $e->getType()->value,
            'adresse' => $e->getAdresse(),
            'latitude' => $e->getLatitude(),
            'longitude' => $e->getLongitude(),
            'horaires' => $e->getHoraires(),
            'description' => $e->getDescription(),
            'logo' => $this->url($e->getLogo()),
        ];
        if ($prive) {
            $data['numeroOfficiel'] = $e->getNumeroOfficiel();
            $data['justificatifFourni'] = null !== $e->getJustificatif();
        }

        return $data;
    }

    public function offre(Offre $o, ?float $distanceKm = null, bool $detail = false): array
    {
        $net = $o->montantTotal();
        $fraisOffre = $this->frais->fraisSur($net);
        $expiration = $o->getDateExpiration();
        $data = [
            'id' => $o->getId(),
            'titre' => $o->getTitre(),
            'description' => $o->getDescription(),
            'categorie' => $o->getCategorie()->value,
            'quantite' => $o->getQuantite(),
            'unite' => $o->getUnite()->value,
            'type' => $o->getType()->value,
            'prix' => $o->getPrix(),
            'valeurInitiale' => $o->getValeurInitiale(),
            // Frais FoodLoop : entrée = prix saisi par le commerçant (montantNet), sortie = prix payé par l'acheteur (montantClient)
            'fraisPourcentage' => $this->frais->pourcentage(),
            'montantNet' => $net,
            'fraisFoodloop' => $fraisOffre,
            'montantClient' => round($net + $fraisOffre, 2),
            // Délais
            'delaiRestantMinutes' => $expiration ? max(0, intdiv($expiration->getTimestamp() - time(), 60)) : null,
            'annulationLimite' => $this->date($o->getDebutCreneau()?->modify("-{$this->delaiAnnulationMin} minutes")),
            'statut' => $o->getStatut()->value,
            'datePublication' => $this->date($o->getDatePublication()),
            'dateExpiration' => $this->date($o->getDateExpiration()),
            'debutCreneau' => $this->date($o->getDebutCreneau()),
            'finCreneau' => $this->date($o->getFinCreneau()),
            'photo' => $this->url($o->getPhoto()),
            'allergenes' => $o->getAllergenes(),
            'reserveeAuxAssociations' => $o->isReserveeAuxAssociations(),
            'distanceKm' => $distanceKm,
            'etablissement' => $this->etablissement($o->getEtablissement()),
        ];
        if ($detail) {
            $data['etablissement']['telephone'] = $o->getEtablissement()->getUser()->getTelephone();
        }

        return $data;
    }

    public function reservation(Reservation $r, bool $pourDonateur = false): array
    {
        $data = [
            'id' => $r->getId(),
            'codeRetrait' => $r->getCodeRetrait(),
            'qrCode' => $r->getQrToken() ? $this->url('/r/'.$r->getQrToken()) : null, // URL opaque : aucune donnée lisible
            'quantite' => $r->getQuantite(),
            'montant' => $r->getMontant(),
            'fraisFoodloop' => $r->getFraisFoodloop(),
            'montantNet' => $r->getMontantNet(),
            'statut' => $r->getStatut()->value,
            'dateReservation' => $this->date($r->getDateReservation()),
            'dateRetrait' => $this->date($r->getDateRetrait()),
            'offre' => $this->offre($r->getOffre()),
        ];
        if (!$pourDonateur) {
            $dejaNote = StatutReservation::RECUPEREE === $r->getStatut() && $this->avis->existePourReservation($r);
            $data['peutNoter'] = StatutReservation::RECUPEREE === $r->getStatut() && !$dejaNote;
            $data['avisDonne'] = $dejaNote;
            $data['peutSignaler'] = true; // signalement possible dès la réservation
        }
        if ($pourDonateur) {
            unset($data['codeRetrait'], $data['qrCode']); // le donateur saisit/scanne le code du bénéficiaire
            $data['beneficiaire'] = ['id' => $r->getBeneficiaire()->getId(), 'nom' => $r->getBeneficiaire()->getNom(), 'telephone' => $r->getBeneficiaire()->getTelephone()];
        }

        return $data;
    }

    /** Vue administrateur d'une réservation (bouton « Détails » du back-office). */
    public function reservationAdmin(Reservation $r): array
    {
        $o = $r->getOffre();
        $b = $r->getBeneficiaire();

        return [
            'id' => $r->getId(),
            'statut' => $r->getStatut()->value,
            'quantite' => $r->getQuantite(),
            'montant' => $r->getMontant(),
            'fraisFoodloop' => $r->getFraisFoodloop(),
            'montantNet' => $r->getMontantNet(),
            'dateReservation' => $this->date($r->getDateReservation()),
            'dateRetrait' => $this->date($r->getDateRetrait()),
            'offre' => ['id' => $o->getId(), 'titre' => $o->getTitre(), 'type' => $o->getType()->value, 'statut' => $o->getStatut()->value, 'debutCreneau' => $this->date($o->getDebutCreneau()), 'finCreneau' => $this->date($o->getFinCreneau())],
            'etablissement' => ['id' => $o->getEtablissement()->getId(), 'nom' => $o->getEtablissement()->getNom()],
            'beneficiaire' => ['id' => $b->getId(), 'nom' => $b->getNom(), 'email' => $b->getEmail(), 'role' => $b->isAssociation() ? 'ASSOCIATION' : 'CLIENT'],
        ];
    }

    public function notification(Notification $n): array
    {
        return [
            'id' => $n->getId(),
            'type' => $n->getType()->value,
            'titre' => $n->getTitre(),
            'message' => $n->getMessage(),
            'isRead' => $n->isRead(),
            'data' => $n->getData(),
            'dateEnvoi' => $this->date($n->getCreatedAt()),
        ];
    }

    public function signalement(Signalement $s): array
    {
        return [
            'id' => $s->getId(),
            'motif' => $s->getMotif(),
            'description' => $s->getDescription(),
            'statut' => $s->getStatut()->value,
            'dateCreation' => $this->date($s->getCreatedAt()),
            'dateTraitement' => $this->date($s->getDateTraitement()),
            'auteur' => ['id' => $s->getAuteur()->getId(), 'nom' => $s->getAuteur()->getNom()],
            'offre' => ['id' => $s->getOffre()->getId(), 'titre' => $s->getOffre()->getTitre(), 'statut' => $s->getOffre()->getStatut()->value],
        ];
    }

    private function date(?\DateTimeInterface $d): ?string
    {
        return $d?->format(\DATE_ATOM);
    }

    private function url(?string $chemin): ?string
    {
        if (!$chemin) {
            return null;
        }
        $req = $this->requestStack->getCurrentRequest();

        return $req ? $req->getSchemeAndHttpHost().$chemin : $chemin;
    }
}
