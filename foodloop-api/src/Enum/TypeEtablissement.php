<?php

namespace App\Enum;

enum TypeEtablissement: string
{
    case RESTAURANT = 'RESTAURANT';
    case HOTEL = 'HOTEL';
    case BOULANGERIE = 'BOULANGERIE';
    case PATISSERIE = 'PATISSERIE';
    case TRAITEUR = 'TRAITEUR';
    case SUPERMARCHE = 'SUPERMARCHE';
    case ASSOCIATION = 'ASSOCIATION';
}
