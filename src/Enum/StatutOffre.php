<?php

namespace App\Enum;

enum StatutOffre: string
{
    case DISPONIBLE = 'DISPONIBLE';
    case RESERVEE = 'RESERVEE';
    case TERMINEE = 'TERMINEE';
    case EXPIREE = 'EXPIREE';
    case ANNULEE = 'ANNULEE';
    case MASQUEE = 'MASQUEE';
}
