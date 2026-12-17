<?php

namespace App\Enum;

enum StatutUser: string
{
    case ACTIF = 'ACTIF';
    case EN_ATTENTE = 'EN_ATTENTE';
    case REFUSE = 'REFUSE';
    case SUSPENDU = 'SUSPENDU';
}
