<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ForgotPasswordDto
{
    public function __construct(
        #[Assert\NotBlank, Assert\Email]
        public readonly string $email = '',
    ) {
    }
}
