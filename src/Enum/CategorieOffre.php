<?php

namespace App\Enum;

enum CategorieOffre: string
{
    case PAIN = 'PAIN';
    case VIENNOISERIE = 'VIENNOISERIE';
    case PATISSERIE = 'PATISSERIE';
    case PLAT_CUISINE = 'PLAT_CUISINE';
    case FRUITS_LEGUMES = 'FRUITS_LEGUMES';
    case PRODUITS_LAITIERS = 'PRODUITS_LAITIERS';
    case VIANDE_POISSON = 'VIANDE_POISSON';
    case BOISSON = 'BOISSON';
    case AUTRE = 'AUTRE';
}
