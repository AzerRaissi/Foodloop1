<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CodeRetraitDto
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 40)]
        public readonly string $code = '',
    ) {
    }
}
