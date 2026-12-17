<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Frais de service FoodLoop : un pourcentage du montant net d'une vente, payé par l'acheteur en plus du prix.
 * Entrée  = prix saisi par le commerçant (il le reçoit en intégralité).
 * Sortie  = prix affiché à l'acheteur (prix + frais). Les dons sont toujours gratuits (frais = 0).
 */
class FraisService
{
    public function __construct(#[Autowire('%app.frais_foodloop_pct%')] private readonly float $pourcentage)
    {
    }

    public function pourcentage(): float
    {
        return $this->pourcentage;
    }

    public function fraisSur(float $montantNet): float
    {
        return $montantNet > 0 ? round($montantNet * $this->pourcentage / 100, 2) : 0.0;
    }

    /** @return array{pourcentage: float, net: float, frais: float, total: float} */
    public function detail(float $montantNet): array
    {
        $net = round(max(0.0, $montantNet), 2);
        $frais = $this->fraisSur($net);

        return ['pourcentage' => $this->pourcentage, 'net' => $net, 'frais' => $frais, 'total' => round($net + $frais, 2)];
    }
}
