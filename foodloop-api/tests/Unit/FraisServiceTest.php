<?php

namespace App\Tests\Unit;

use App\Service\FraisService;
use PHPUnit\Framework\TestCase;

final class FraisServiceTest extends TestCase
{
    public function testFraisSontUnPourcentageDuMontantNet(): void
    {
        $d = (new FraisService(10.0))->detail(45.0);

        self::assertSame(45.0, $d['net']);
        self::assertSame(4.5, $d['frais']);
        self::assertSame(49.5, $d['total']);
    }

    public function testUnDonNeGenerePasDeFrais(): void
    {
        self::assertSame(0.0, (new FraisService(10.0))->fraisSur(0.0));
        self::assertSame(0.0, (new FraisService(10.0))->detail(-5)['total']);
    }

    public function testArrondiADeuxDecimales(): void
    {
        self::assertSame(0.33, (new FraisService(10.0))->fraisSur(3.33));
    }
}
