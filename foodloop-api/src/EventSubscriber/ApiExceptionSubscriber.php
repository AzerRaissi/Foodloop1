<?php

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/** Réponses d'erreur JSON homogènes pour /api. */
final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.debug%')] private readonly bool $debug,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onException', 0]];
    }

    public function onException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }
        $e = $event->getThrowable();

        $previous = $e->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $erreurs = [];
            foreach ($previous->getViolations() as $v) {
                $erreurs[$v->getPropertyPath() ?: '_global'][] = $v->getMessage();
            }
            $event->setResponse(new JsonResponse(['error' => 'Données invalides.', 'violations' => $erreurs], 422));

            return;
        }

        if ($e instanceof HttpExceptionInterface) {
            $message = $e->getMessage() ?: (JsonResponse::$statusTexts[$e->getStatusCode()] ?? 'Erreur');
            $event->setResponse(new JsonResponse(['error' => $message], $e->getStatusCode(), $e->getHeaders()));

            return;
        }

        $this->logger->error($e->getMessage(), ['exception' => $e]);
        $event->setResponse(new JsonResponse(
            ['error' => $this->debug ? $e->getMessage() : 'Erreur interne du serveur.'],
            500,
        ));
    }
}
