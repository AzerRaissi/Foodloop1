<?php

namespace App\Controller;

use App\Entity\AuditLog;
use App\Repository\AuditLogRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Consultation du journal d'audit (ROLE_ADMIN via access_control : ^/api/admin). */
#[Route('/api/admin/audit', methods: ['GET'])]
final class AuditController extends AbstractController
{
    public function __invoke(Request $request, AuditLogRepository $repo): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(100, max(1, $request->query->getInt('limit', 25)));
        $qb = $repo->adminQuery()->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
        $paginator = new Paginator($qb, true);

        return $this->json([
            'items' => array_map(static fn (AuditLog $l) => [
                'id' => $l->getId(),
                'acteur' => $l->getActeur()?->getEmail(),
                'methode' => $l->getMethode(),
                'chemin' => $l->getChemin(),
                'statut' => $l->getStatutHttp(),
                'ip' => $l->getIp(),
                'date' => $l->getCreatedAt()->format(\DATE_ATOM),
            ], iterator_to_array($paginator)),
            'page' => $page,
            'limit' => $limit,
            'total' => \count($paginator),
        ]);
    }
}
