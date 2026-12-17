<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Changement de mot de passe depuis le profil. */
final class ChangePasswordDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le mot de passe actuel est obligatoire.')]
        public readonly string $actuel = '',
        #[Assert\NotBlank, Assert\Length(min: 8, max: 72, minMessage: 'Le nouveau mot de passe doit contenir au moins 8 caractères.')]
        public readonly string $nouveau = '',
    ) {
    }
}
