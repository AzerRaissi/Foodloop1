<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ExpoTokenDto
{
    public function __construct(
        #[Assert\Regex(pattern: '/^Expo(nent)?PushToken\[.+\]$/', message: 'Jeton Expo invalide.')]
        public readonly ?string $expoToken = null,
    ) {
    }
}
