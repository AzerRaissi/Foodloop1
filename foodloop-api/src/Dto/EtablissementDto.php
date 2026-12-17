<?php

namespace App\Dto;

use App\Enum\TypeEtablissement;
use Symfony\Component\Validator\Constraints as Assert;

/** F1.4 : gestion du profil de l'établissement. */
final class EtablissementDto
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 150)]
        public readonly string $nom = '',
        public readonly ?TypeEtablissement $type = null,
        #[Assert\Length(max: 255)]
        public readonly ?string $adresse = null,
        #[Assert\Range(min: -90, max: 90)]
        public readonly ?float $latitude = null,
        #[Assert\Range(min: -180, max: 180)]
        public readonly ?float $longitude = null,
        public readonly ?string $horaires = null,
        #[Assert\Length(max: 30)]
        public readonly ?string $numeroOfficiel = null,
        #[Assert\Length(max: 1500)]
        public readonly ?string $description = null,
    ) {
    }
}
