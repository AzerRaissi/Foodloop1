<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class AvisDto
{
    #[Assert\NotNull]
    #[Assert\Range(min: 1, max: 5, notInRangeMessage: 'La note doit être comprise entre 1 et 5.')]
    public ?int $note = null;

    #[Assert\Length(max: 1000)]
    public ?string $commentaire = null;
}
