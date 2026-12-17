<?php

namespace App\Tests\Functional;

final class ApiFlowTest extends ApiTestCase
{
    public function testHealthEstPublicEtAjouteLesEntetesDeSecurite(): void
    {
        $client = static::createClient();
        $data = $this->appeler($client, 'GET', '/api/health');

        self::assertResponseIsSuccessful();
        self::assertSame('ok', $data['status']);
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
    }

    public function testReadinessVerifieLaBase(): void
    {
        $client = static::createClient();
        $data = $this->appeler($client, 'GET', '/api/health/ready');

        self::assertResponseIsSuccessful();
        self::assertSame('ok', $data['database']);
    }

    public function testRouteProtegeeSansJetonRetourne401(): void
    {
        $client = static::createClient();
        $this->appeler($client, 'GET', '/api/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testMauvaisMotDePasseRetourne401(): void
    {
        $client = static::createClient();
        $client->jsonRequest('POST', '/api/auth/login', ['email' => 'client@foodloop.tn', 'password' => 'faux']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testClientNAccedePasAAdministration(): void
    {
        $client = static::createClient();
        $jeton = $this->jeton($client, 'client@foodloop.tn');
        $this->appeler($client, 'GET', '/api/admin/users', $jeton);

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminConsulteLesStatsGlobalesEtLeJournalDAudit(): void
    {
        $client = static::createClient();
        $jeton = $this->jeton($client, 'admin@foodloop.tn');

        $stats = $this->appeler($client, 'GET', '/api/stats/global', $jeton);
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('resume', $stats);
        self::assertArrayHasKey('classement', $stats);

        $audit = $this->appeler($client, 'GET', '/api/admin/audit', $jeton);
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('items', $audit);
    }

    public function testAssociationEnAttenteNePeutPasReserver(): void
    {
        $client = static::createClient();
        $jeton = $this->jeton($client, 'asso.attente@foodloop.tn');
        $offres = $this->appeler($client, 'GET', '/api/offres', $jeton);
        $id = $offres['items'][0]['id'] ?? null;
        self::assertNotNull($id, 'Les fixtures doivent contenir au moins une offre.');

        $this->appeler($client, 'POST', "/api/offres/{$id}/reserver", $jeton);
        self::assertResponseStatusCodeSame(403);
    }

    public function testPageQrPubliqueNAfficheAucuneDonnee(): void
    {
        $client = static::createClient();
        $client->request('GET', '/r/'.str_repeat('a', 32));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'FoodLoop');
        self::assertStringNotContainsString('DEMO2345', $client->getResponse()->getContent());
    }

    public function testAdminConsulteLesReservationsAvecLeDetailDeLOffre(): void
    {
        $client = static::createClient();
        $jeton = $this->jeton($client, 'admin@foodloop.tn');

        $liste = $this->appeler($client, 'GET', '/api/admin/reservations', $jeton);
        self::assertResponseIsSuccessful();
        self::assertNotEmpty($liste['items']);

        $detail = $this->appeler($client, 'GET', '/api/admin/reservations/'.$liste['items'][0]['id'], $jeton);
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('id', $detail['offre']);
        self::assertArrayHasKey('titre', $detail['offre']);
    }

    public function testFraisFoodloopSimulation(): void
    {
        $client = static::createClient();
        $jeton = $this->jeton($client, 'client@foodloop.tn');
        $data = $this->appeler($client, 'GET', '/api/frais/simuler?prix=10&quantite=2', $jeton);

        self::assertResponseIsSuccessful();
        self::assertSame(20.0, (float) $data['net']);
        self::assertEqualsWithDelta($data['net'] + $data['frais'], $data['total'], 0.001);
    }

    public function testCodeDeSecuriteInvalideRetourne422(): void
    {
        $client = static::createClient();
        $client->jsonRequest('POST', '/api/auth/reset-password', ['email' => 'client@foodloop.tn', 'code' => '123456', 'password' => 'NouveauMdp123']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testFavorisSontIdempotents(): void
    {
        $client = static::createClient();
        $jeton = $this->jeton($client, 'client@foodloop.tn');
        $offres = $this->appeler($client, 'GET', '/api/offres', $jeton);
        $etabId = $offres['items'][0]['etablissement']['id'];

        $this->appeler($client, 'PUT', "/api/etablissements/{$etabId}/favori", $jeton);
        $this->appeler($client, 'PUT', "/api/etablissements/{$etabId}/favori", $jeton);
        self::assertResponseIsSuccessful();

        $liste = $this->appeler($client, 'GET', '/api/me/favoris', $jeton);
        self::assertCount(1, array_filter($liste, static fn (array $e) => $e['id'] === $etabId));

        $this->appeler($client, 'DELETE', "/api/etablissements/{$etabId}/favori", $jeton);
        self::assertResponseStatusCodeSame(204);
    }
}
