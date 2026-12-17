<?php

namespace App\Tests\Unit;

use App\Entity\Etablissement;
use App\Entity\Offre;
use App\Entity\Reservation;
use App\Enum\StatutOffre;
use App\Enum\TypeOffre;
use PHPUnit\Framework\TestCase;

final class OffreTest extends TestCase
{
    private function offre(string $expiration = '+2 hours'): Offre
    {
        return (new Offre())
            ->setTitre('Pain')
            ->setDateExpiration(new \DateTimeImmutable($expiration))
            ->setDebutCreneau(new \DateTimeImmutable('+30 minutes'))
            ->setFinCreneau(new \DateTimeImmutable('+90 minutes'));
    }

    public function testRg1OffreDisponibleNonExpireeEstReservable(): void
    {
        self::assertTrue($this->offre()->estReservable());
    }

    public function testRg1OffreExpireeNEstPasReservable(): void
    {
        self::assertFalse($this->offre('-1 minute')->estReservable());
    }

    public function testRg2OffreDejaReserveeNEstPasReservable(): void
    {
        self::assertFalse($this->offre()->setStatut(StatutOffre::RESERVEE)->estReservable());
    }

    public function testMontantTotal(): void
    {
        $vente = $this->offre()->setType(TypeOffre::VENTE)->setPrix(4.5)->setQuantite(2);
        self::assertSame(9.0, $vente->montantTotal());
        self::assertSame(0.0, $this->offre()->setType(TypeOffre::DON)->setPrix(4.5)->montantTotal());
    }

    public function testDistanceHaversine(): void
    {
        $e = (new Etablissement())->setLatitude(36.8065)->setLongitude(10.1815);
        self::assertEqualsWithDelta(0.0, $e->distanceDe(36.8065, 10.1815), 0.01);
        // Tunis → Sidi Bou Saïd ≈ 18 km
        self::assertEqualsWithDelta(18.0, $e->distanceDe(36.8702, 10.3415), 3.0);
    }

    public function testCodeRetraitEtQr(): void
    {
        $r = (new Reservation())->setCodeRetrait('ABCD2345');
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', (string) $r->getQrToken());
        self::assertStringNotContainsStringIgnoringCase('ABCD2345', (string) $r->getQrToken(), 'Le QR ne doit contenir aucune donnée lisible.');
    }
}
