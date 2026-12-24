<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base des tests d'intégration : nécessite une base de test chargée avec les fixtures
 *   APP_ENV=test php bin/console doctrine:database:create && doctrine:migrations:migrate -n && doctrine:fixtures:load -n.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const MOT_DE_PASSE = 'Password123!';

    protected function jeton(KernelBrowser $client, string $email): string
    {
        $client->jsonRequest('POST', '/api/auth/login', ['email' => $email, 'password' => self::MOT_DE_PASSE]);
        self::assertResponseIsSuccessful();

        return json_decode($client->getResponse()->getContent(), true)['token'];
    }

    protected function appeler(KernelBrowser $client, string $methode, string $url, ?string $jeton = null, array $corps = []): array
    {
        $client->jsonRequest($methode, $url, $corps, $jeton ? ['HTTP_AUTHORIZATION' => 'Bearer '.$jeton] : []);

        return json_decode($client->getResponse()->getContent() ?: '[]', true) ?? [];
    }
}
