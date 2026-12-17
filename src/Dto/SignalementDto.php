<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class SignalementDto
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 150)]
        public readonly string $motif = '',
        #[Assert\Length(max: 2000)]
        public readonly ?string $description = null,
    ) {
    }
}
