<?php

namespace App\Enum;

enum TypeNotification: string
{
    case NOUVELLE_OFFRE = 'NOUVELLE_OFFRE';
    case RESERVATION = 'RESERVATION';
    case CONFIRMATION = 'CONFIRMATION';
    case RAPPEL = 'RAPPEL';
    case EXPIRATION = 'EXPIRATION';
    case COMPTE = 'COMPTE';
}
