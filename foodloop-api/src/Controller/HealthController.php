<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    /** Liveness : le processus répond. */
    #[Route('/api/health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json(['status' => 'ok', 'app' => 'FoodLoop API', 'time' => (new \DateTimeImmutable())->format(\DATE_ATOM)]);
    }

    /** Readiness : dépendances disponibles (base de données, file Messenger). Utilisé par Docker / Kubernetes. */
    #[Route('/api/health/ready', methods: ['GET'])]
    public function ready(Connection $db): JsonResponse
    {
        $checks = [];
        try {
            $db->executeQuery('SELECT 1');
            $checks['database'] = 'ok';
        } catch (\Throwable) {
            $checks['database'] = 'down';
        }
        try {
            $checks['messenger_failed'] = (int) $db->fetchOne("SELECT COUNT(*) FROM messenger_messages WHERE queue_name = 'failed'");
        } catch (\Throwable) {
            $checks['messenger_failed'] = null;
        }
        $ok = 'ok' === $checks['database'];

        return $this->json(['status' => $ok ? 'ready' : 'degraded'] + $checks, $ok ? 200 : 503);
    }
}
