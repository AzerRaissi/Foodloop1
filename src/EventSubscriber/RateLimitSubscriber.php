<?php

namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactory;

/** Limite le débit des endpoints sensibles (anti brute-force / spam) : 429 + Retry-After. */
final class RateLimitSubscriber implements EventSubscriberInterface
{
    private const CHEMINS_SENSIBLES = ['/api/auth/register', '/api/auth/forgot-password', '/api/auth/reset-password'];

    public function __construct(
        #[Autowire(service: 'limiter.auth_sensible')] private readonly RateLimiterFactory $authLimiter,
        #[Autowire(service: 'limiter.api_global')] private readonly RateLimiterFactory $apiLimiter,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 20]];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $chemin = $request->getPathInfo();
        if (!$event->isMainRequest() || !str_starts_with($chemin, '/api') || str_starts_with($chemin, '/api/health')) {
            return;
        }
        $cle = $request->getClientIp() ?? 'anonyme';
        $limiter = \in_array($chemin, self::CHEMINS_SENSIBLES, true) ? $this->authLimiter : $this->apiLimiter;
        $limite = $limiter->create($cle)->consume();
        if (!$limite->isAccepted()) {
            $attente = max(1, $limite->getRetryAfter()->getTimestamp() - time());
            $event->setResponse(new JsonResponse(['error' => 'Trop de requêtes, réessayez plus tard.'], 429, ['Retry-After' => (string) $attente]));
        }
    }
}
