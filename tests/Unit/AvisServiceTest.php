<?php

namespace App\Tests\Unit;

use App\Dto\AvisDto;
use App\Entity\Etablissement;
use App\Entity\Offre;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutReservation;
use App\Repository\AvisRepository;
use App\Service\AvisService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class AvisServiceTest extends TestCase
{
    private function service(bool $dejaNote = false, ?int $persistCalls = null): AvisService
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($persistCalls ? self::exactly($persistCalls) : self::any())->method('persist');
        $repo = $this->createMock(AvisRepository::class);
        $repo->method('existePourReservation')->willReturn($dejaNote);

        return new AvisService($em, $repo);
    }

    private function reservation(User $benef, StatutReservation $statut): Reservation
    {
        $offre = (new Offre())->setEtablissement(new Etablissement());

        return (new Reservation())->setOffre($offre)->setBeneficiaire($benef)->setStatut($statut);
    }

    private function dto(int $note = 4): AvisDto
    {
        $d = new AvisDto();
        $d->note = $note;
        $d->commentaire = '  Très bon accueil  ';

        return $d;
    }

    public function testBeneficiaireApresRetraitPeutNoter(): void
    {
        $user = new User();
        $avis = $this->service(false, 1)->noter($user, $this->reservation($user, StatutReservation::RECUPEREE), $this->dto());

        self::assertSame(4, $avis->getNote());
        self::assertSame('Très bon accueil', $avis->getCommentaire());
    }

    public function testUnTiersNePeutPasNoter(): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        $this->service()->noter(new User(), $this->reservation(new User(), StatutReservation::RECUPEREE), $this->dto());
    }

    public function testRetraitNonValideInterditLaNotation(): void
    {
        $user = new User();
        $this->expectException(ConflictHttpException::class);
        $this->service()->noter($user, $this->reservation($user, StatutReservation::ACTIVE), $this->dto());
    }

    public function testUnSeulAvisParReservation(): void
    {
        $user = new User();
        $this->expectException(ConflictHttpException::class);
        $this->service(true)->noter($user, $this->reservation($user, StatutReservation::RECUPEREE), $this->dto());
    }
}
