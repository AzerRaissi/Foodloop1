<?php

namespace App\EventSubscriber;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Trace toute action d'écriture sur /api/admin (valider, suspendre, masquer…).
 * S'exécute après l'envoi de la réponse (kernel.terminate) : aucun impact sur la latence.
 */
final class AdminAuditSubscriber implements EventSubscriberInterface
{
    private const METHODES_ECRITURE = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TokenStorageInterface $tokens,
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::TERMINATE => 'onTerminate'];
    }

    public function onTerminate(TerminateEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/admin') || !\in_array($request->getMethod(), self::METHODES_ECRITURE, true)) {
            return;
        }
        $user = $this->tokens->getToken()?->getUser();
        try {
            $this->em->persist(new AuditLog(
                $user instanceof User ? $this->em->getReference(User::class, $user->getId()) : null,
                $request->getMethod(),
                $request->getPathInfo(),
                $event->getResponse()->getStatusCode(),
                $request->getClientIp(),
            ));
            $this->em->flush();
        } catch (\Throwable $e) {
            $this->logger->error('Audit non enregistré : '.$e->getMessage());
        }
    }
}
