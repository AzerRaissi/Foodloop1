<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Envoi de notifications push via l'API Expo (application mobile). */
class ExpoPushService
{
    private const ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function send(?string $expoToken, string $titre, string $message, array $data = []): void
    {
        if (!$expoToken || !preg_match('/^Expo(nent)?PushToken\[.+\]$/', $expoToken)) {
            return;
        }

        try {
            $this->http->request('POST', self::ENDPOINT, [
                'json' => [
                    'to' => $expoToken,
                    'title' => $titre,
                    'body' => $message,
                    'data' => $data,
                    'sound' => 'default',
                ],
                'timeout' => 5,
            ])->getStatusCode();
        } catch (\Throwable $e) {
            $this->logger->warning('Échec envoi push Expo : '.$e->getMessage());
        }
    }
}
