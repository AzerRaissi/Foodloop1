<?php

namespace App\Service;

use App\Dto\OffreDto;
use App\Entity\Offre;
use App\Entity\User;
use App\Enum\StatutOffre;
use App\Repository\OffreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class OffreService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OffreRepository $offres,
        private readonly NotificationService $notifications,
        #[Autowire('%app.expiration_alerte_minutes%')] private readonly int $alerteMinutes,
    ) {
    }

    /** F2.1 */
    public function creer(User $user, OffreDto $dto): Offre
    {
        $etab = $user->getEtablissement();
        if (!$etab || !$user->isRestaurant()) {
            throw new AccessDeniedHttpException('Seuls les établissements donateurs peuvent publier des offres.');
        }

        $offre = (new Offre())->setEtablissement($etab);
        $this->hydrater($offre, $dto);
        $this->em->persist($offre);
        $this->em->flush();

        $this->notifications->nouvelleOffre($offre);

        return $offre;
    }

    /** F2.2 – les droits (propriétaire + statut DISPONIBLE, RG3/RG7) sont vérifiés par OffreVoter. */
    public function modifier(Offre $offre, OffreDto $dto): Offre
    {
        $this->hydrater($offre, $dto);
        $this->em->flush();

        return $offre;
    }

    /** Suppression par le donateur → statut ANNULEE (cycle de vie §5). */
    public function supprimer(Offre $offre): void
    {
        $offre->setStatut(StatutOffre::ANNULEE);
        $this->em->flush();
    }

    /** F2.3 : copie d'une offre, créneaux décalés au futur. */
    public function dupliquer(Offre $source): Offre
    {
        $now = new \DateTimeImmutable();
        $jours = 0;
        do {
            ++$jours;
            $fin = $source->getFinCreneau()->modify("+{$jours} days");
            $exp = $source->getDateExpiration()->modify("+{$jours} days");
        } while ($fin <= $now || $exp <= $now);

        $copie = (new Offre())
            ->setEtablissement($source->getEtablissement())
            ->setTitre($source->getTitre())
            ->setDescription($source->getDescription())
            ->setCategorie($source->getCategorie())
            ->setQuantite($source->getQuantite())
            ->setUnite($source->getUnite())
            ->setType($source->getType())
            ->setPrix($source->getPrix())
            ->setValeurInitiale($source->getValeurInitiale())
            ->setDateExpiration($exp)
            ->setDebutCreneau($source->getDebutCreneau()->modify("+{$jours} days"))
            ->setFinCreneau($fin)
            ->setPhoto($source->getPhoto())
            ->setAllergenes($source->getAllergenes())
            ->setReserveeAuxAssociations($source->isReserveeAuxAssociations());

        $this->em->persist($copie);
        $this->em->flush();
        $this->notifications->nouvelleOffre($copie);

        return $copie;
    }

    /** Modération admin. */
    public function masquer(Offre $offre): void
    {
        $offre->masquer();
        $this->em->flush();
    }

    /** RG6 – retourne le nombre d'offres expirées. */
    public function expirerOffres(): int
    {
        $liste = $this->offres->findAExpirer(new \DateTimeImmutable());
        foreach ($liste as $offre) {
            $offre->setStatut(StatutOffre::EXPIREE);
        }
        $this->em->flush();

        return \count($liste);
    }

    /** Alerte le donateur quand une offre non réservée approche de sa date limite. */
    public function alerterOffresProchesExpiration(): int
    {
        $now = new \DateTimeImmutable();
        $liste = $this->offres->findProchesExpiration($now, $now->modify("+{$this->alerteMinutes} minutes"));
        foreach ($liste as $offre) {
            $offre->setAlerteExpirationEnvoyee(true);
            $this->em->flush();
            $this->notifications->offreProcheExpiration($offre);
        }

        return \count($liste);
    }

    private function hydrater(Offre $offre, OffreDto $dto): void
    {
        $offre
            ->setTitre(trim($dto->titre))
            ->setDescription($dto->description)
            ->setCategorie($dto->categorie)
            ->setQuantite($dto->quantite)
            ->setUnite($dto->unite)
            ->setType($dto->type)
            ->setPrix(\App\Enum\TypeOffre::VENTE === $dto->type ? $dto->prix : 0)
            ->setValeurInitiale($dto->valeurInitiale)
            ->setDateExpiration($dto->dateExpiration)
            ->setDebutCreneau($dto->debutCreneau)
            ->setFinCreneau($dto->finCreneau)
            ->setAllergenes($dto->allergenes)
            ->setReserveeAuxAssociations($dto->reserveeAuxAssociations);
    }
}
