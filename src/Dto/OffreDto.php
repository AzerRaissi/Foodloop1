<?php

namespace App\Dto;

use App\Enum\CategorieOffre;
use App\Enum\TypeOffre;
use App\Enum\Unite;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** F2.1 : création / modification d'une offre. */
final class OffreDto
{
    /** @param string[] $allergenes */
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 150)]
        public readonly string $titre = '',
        public readonly ?string $description = null,
        public readonly CategorieOffre $categorie = CategorieOffre::AUTRE,
        #[Assert\Positive]
        public readonly float $quantite = 1,
        public readonly Unite $unite = Unite::PORTION,
        public readonly TypeOffre $type = TypeOffre::DON,
        #[Assert\PositiveOrZero]
        public readonly float $prix = 0,
        #[Assert\PositiveOrZero]
        public readonly ?float $valeurInitiale = null,
        public readonly ?\DateTimeImmutable $dateExpiration = null,
        public readonly ?\DateTimeImmutable $debutCreneau = null,
        public readonly ?\DateTimeImmutable $finCreneau = null,
        #[Assert\All([new Assert\Length(max: 50)])]
        public readonly array $allergenes = [],
        public readonly bool $reserveeAuxAssociations = false,
    ) {
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $now = new \DateTimeImmutable();

        foreach (['dateExpiration', 'debutCreneau', 'finCreneau'] as $champ) {
            if (null === $this->$champ) {
                $context->buildViolation('Ce champ est obligatoire.')->atPath($champ)->addViolation();
            }
        }
        if (!$this->dateExpiration || !$this->debutCreneau || !$this->finCreneau) {
            return;
        }
        // RG10 : la date limite doit être postérieure à la date de publication (= maintenant)
        if ($this->dateExpiration <= $now) {
            $context->buildViolation('La date limite doit être postérieure à la date de publication.')->atPath('dateExpiration')->addViolation();
        }
        if ($this->finCreneau <= $this->debutCreneau) {
            $context->buildViolation('La fin du créneau doit être après son début.')->atPath('finCreneau')->addViolation();
        }
        if ($this->finCreneau <= $now) {
            $context->buildViolation('Le créneau de retrait doit se terminer dans le futur.')->atPath('finCreneau')->addViolation();
        }
        if (TypeOffre::VENTE === $this->type && $this->prix <= 0) {
            $context->buildViolation('Le prix est obligatoire pour une vente.')->atPath('prix')->addViolation();
        }
    }
}
