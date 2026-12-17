<?php

namespace App\Controller;

use App\Entity\User;
use App\Security\Roles;
use App\Service\StatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/stats')]
final class StatsController extends AbstractController
{
    public function __construct(private readonly StatsService $stats)
    {
    }

    /**
     * Statistiques personnelles : donateur (ses offres) ou bénéficiaire (son impact).
     * Query : granularite = jour|semaine|mois|annee, de, a (ISO 8601)
     */
    #[Route('/me', methods: ['GET'])]
    public function moi(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        [$etab, $benef] = $this->portee($user);
        [$de, $a] = $this->periode($request);
        $granularite = (string) $request->query->get('granularite', 'mois');

        return $this->json([
            'resume' => $this->stats->resume($etab, $benef, $de, $a),
            'evolution' => $this->stats->evolution($granularite, $etab, $benef, $de, $a),
        ]);
    }

    /** Export CSV des statistiques personnelles. */
    #[Route('/me/export', methods: ['GET'])]
    public function exporter(Request $request, #[CurrentUser] User $user): Response
    {
        [$etab, $benef] = $this->portee($user);
        [$de, $a] = $this->periode($request);
        $csv = $this->stats->exportCsv($this->stats->evolution((string) $request->query->get('granularite', 'mois'), $etab, $benef, $de, $a));

        return new Response("\xEF\xBB\xBF".$csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="foodloop-stats.csv"',
        ]);
    }

    /** Statistiques globales de la plateforme + classement des commerçants. */
    #[Route('/global', methods: ['GET'])]
    public function globales(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted(Roles::ADMIN);
        [$de, $a] = $this->periode($request);

        return $this->json([
            'resume' => $this->stats->resume(null, null, $de, $a),
            'evolution' => $this->stats->evolution((string) $request->query->get('granularite', 'mois'), null, null, $de, $a),
            'classement' => $this->stats->classementCommercants(10),
            'plateforme' => ['fraisFoodloop' => $this->stats->fraisPlateforme($de, $a)],
        ]);
    }

    /** @return array{0:?\App\Entity\Etablissement,1:?User} */
    private function portee(User $user): array
    {
        if ($user->isRestaurant() && $user->getEtablissement()) {
            return [$user->getEtablissement(), null];
        }

        return [null, $user]; // association / client : impact personnel
    }

    /** @return array{0:?\DateTimeImmutable,1:?\DateTimeImmutable} */
    private function periode(Request $request): array
    {
        $parse = static function (?string $v): ?\DateTimeImmutable {
            try {
                return $v ? new \DateTimeImmutable($v) : null;
            } catch (\Exception) {
                return null;
            }
        };

        return [$parse($request->query->get('de')), $parse($request->query->get('a'))];
    }
}
