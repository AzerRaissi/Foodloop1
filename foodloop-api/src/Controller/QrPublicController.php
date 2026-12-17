<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page ouverte quand un QR code de retrait est scanné avec un appareil photo ordinaire.
 * Elle n'affiche AUCUNE donnée (ni offre, ni code, ni nom) et ne valide rien : la validation, à usage unique,
 * se fait uniquement depuis l'espace commerçant authentifié (POST /api/reservations/valider-retrait).
 */
final class QrPublicController extends AbstractController
{
    #[Route('/r/{token}', requirements: ['token' => '[a-fA-F0-9]{32}'], methods: ['GET'])]
    public function __invoke(string $token): Response
    {
        $html = <<<'HTML'
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>FoodLoop</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,sans-serif;background:#f6f7f5;color:#1d2420;text-align:center}main{padding:24px}h1{font-size:40px;margin:0}h1 span{color:#2f7d4f}p{color:#68736c;max-width:320px}</style></head>
<body><main><h1>Food<span>Loop</span></h1><p>Ce QR code est un justificatif de retrait. Le commerçant le valide depuis l'application FoodLoop.</p></main></body></html>
HTML;

        return new Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store']);
    }
}
