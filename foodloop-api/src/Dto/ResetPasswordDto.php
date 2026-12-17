<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ResetPasswordDto
{
    public function __construct(
        #[Assert\NotBlank, Assert\Email]
        public readonly string $email = '',
        #[Assert\NotBlank, Assert\Regex(pattern: '/^\d{6}$/', message: 'Le code de sécurité comporte 6 chiffres.')]
        public readonly string $code = '',
        #[Assert\NotBlank, Assert\Length(min: 8, max: 72)]
        public readonly string $password = '',
    ) {
    }
}
