<?php

namespace App\Enum;

enum StatutSignalement: string
{
    case OUVERT = 'OUVERT';
    case TRAITE = 'TRAITE';
    case REJETE = 'REJETE';
}
