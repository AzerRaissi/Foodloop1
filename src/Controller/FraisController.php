<?php

namespace App\Controller;

use App\Service\FraisService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class FraisController extends AbstractController
{
    /** Simulateur pour le formulaire d'offre : prix saisi (entrée) → prix payé par l'acheteur (sortie). Query : prix, quantite */
    #[Route('/api/frais/simuler', methods: ['GET'])]
    public function simuler(Request $request, FraisService $frais): JsonResponse
    {
        $prix = max(0.0, (float) $request->query->get('prix', 0));
        $quantite = max(0.0, (float) $request->query->get('quantite', 1));

        return $this->json($frais->detail($prix * $quantite) + ['prixUnitaire' => $prix, 'quantite' => $quantite]);
    }
}
