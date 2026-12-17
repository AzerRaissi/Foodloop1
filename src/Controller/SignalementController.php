<?php

namespace App\Controller;

use App\Dto\SignalementDto;
use App\Entity\Offre;
use App\Entity\Reservation;
use App\Entity\Signalement;
use App\Entity\User;
use App\Enum\StatutSignalement;
use App\Service\ApiPresenter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
final class SignalementController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly ApiPresenter $presenter)
    {
    }

    /** Signalement d'une offre depuis le catalogue (produit non conforme, etc.) – traité par l'administrateur. */
    #[Route('/offres/{id<\d+>}/signaler', methods: ['POST'])]
    public function signaler(Offre $offre, #[CurrentUser] User $user, #[MapRequestPayload] SignalementDto $dto): JsonResponse
    {
        return $this->json($this->presenter->signalement($this->creer($offre, $user, $dto)), 201);
    }

    /** Signalement depuis ma réservation : réservé au bénéficiaire de cette réservation. */
    #[Route('/reservations/{id<\d+>}/signaler', methods: ['POST'])]
    public function signalerDepuisReservation(Reservation $reservation, #[CurrentUser] User $user, #[MapRequestPayload] SignalementDto $dto): JsonResponse
    {
        if ($reservation->getBeneficiaire() !== $user) {
            throw new AccessDeniedHttpException('Ce n\'est pas votre réservation.');
        }

        return $this->json($this->presenter->signalement($this->creer($reservation->getOffre(), $user, $dto)), 201);
    }

    private function creer(Offre $offre, User $user, SignalementDto $dto): Signalement
    {
        if (!$user->isClient() && !$user->isAssociation()) {
            throw new AccessDeniedHttpException('Seuls les clients et les associations peuvent signaler une offre.');
        }
        if ($offre->getEtablissement()->getUser() === $user) {
            throw new AccessDeniedHttpException('Vous ne pouvez pas signaler votre propre offre.');
        }
        if ($this->em->getRepository(Signalement::class)->findOneBy(['offre' => $offre, 'auteur' => $user, 'statut' => StatutSignalement::OUVERT])) {
            throw new ConflictHttpException('Vous avez déjà signalé cette offre ; le signalement est en cours de traitement.');
        }

        $s = (new Signalement())
            ->setOffre($offre)
            ->setAuteur($user)
            ->setMotif(trim($dto->motif))
            ->setDescription($dto->description);
        $this->em->persist($s);
        $this->em->flush();

        return $s;
    }
}
