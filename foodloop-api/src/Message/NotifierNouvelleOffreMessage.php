<?php

namespace App\Message;

final class NotifierNouvelleOffreMessage
{
    public function __construct(public readonly int $offreId)
    {
    }
}
