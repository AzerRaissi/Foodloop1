<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateProfileDto
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public readonly string $nom = '',
        #[Assert\Length(max: 30)]
        public readonly ?string $telephone = null,
    ) {
    }
}
