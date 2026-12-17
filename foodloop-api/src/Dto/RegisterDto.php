<?php

namespace App\Dto;

use App\Enum\TypeEtablissement;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** F1.1 / F1.5 : inscription avec choix du profil. */
final class RegisterDto
{
    public function __construct(
        #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
        public readonly string $email = '',

        #[Assert\NotBlank, Assert\Length(min: 8, max: 72, minMessage: 'Le mot de passe doit contenir au moins 8 caractères.')]
        public readonly string $password = '',

        #[Assert\NotBlank, Assert\Length(max: 120)]
        public readonly string $nom = '',

        #[Assert\Choice(choices: ['restaurant', 'association', 'client'], message: 'Profil invalide.')]
        public readonly string $profil = 'client',

        #[Assert\Length(max: 30)]
        public readonly ?string $telephone = null,

        #[Assert\IsTrue(message: 'Le consentement RGPD est obligatoire.')]
        public readonly bool $consentementRgpd = false,

        // --- Établissement (restaurant / association) ---
        #[Assert\Length(max: 150)]
        public readonly ?string $nomEtablissement = null,
        public readonly ?TypeEtablissement $typeEtablissement = null,
        #[Assert\Length(max: 255)]
        public readonly ?string $adresse = null,
        #[Assert\Range(min: -90, max: 90)]
        public readonly ?float $latitude = null,
        #[Assert\Range(min: -180, max: 180)]
        public readonly ?float $longitude = null,
        #[Assert\Length(max: 30)]
        public readonly ?string $numeroOfficiel = null,
    ) {
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ('client' === $this->profil) {
            return;
        }
        if (!$this->nomEtablissement) {
            $context->buildViolation('Le nom de l\'établissement est obligatoire.')->atPath('nomEtablissement')->addViolation();
        }
        if (!$this->adresse) {
            $context->buildViolation('L\'adresse est obligatoire.')->atPath('adresse')->addViolation();
        }
        if ('association' === $this->profil && !$this->numeroOfficiel) {
            $context->buildViolation('Le numéro RNA/SIRET est obligatoire pour une association.')->atPath('numeroOfficiel')->addViolation();
        }
        if ('restaurant' === $this->profil && TypeEtablissement::ASSOCIATION === $this->typeEtablissement) {
            $context->buildViolation('Type d\'établissement invalide pour un donateur.')->atPath('typeEtablissement')->addViolation();
        }
    }
}
