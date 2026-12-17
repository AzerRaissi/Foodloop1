<?php

namespace App\Enum;

enum StatutReservation: string
{
    case ACTIVE = 'ACTIVE';
    case RECUPEREE = 'RECUPEREE';
    case ANNULEE = 'ANNULEE';
    case NON_RETIREE = 'NON_RETIREE';
}
