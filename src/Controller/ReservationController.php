<?php

namespace App\Controller;

use App\Dto\CodeRetraitDto;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use App\Security\Roles;
use App\Service\ApiPresenter;
use App\Service\ReservationService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
final class ReservationController extends AbstractController
{
    public function __construct(
        private readonly ReservationService $service,
        private readonly ReservationRepository $reservations,
        private readonly ApiPresenter $presenter,
    ) {
    }

    /** F3.4 / F3.5 – réserve toute l'offre et renvoie le code de retrait. */
    #[Route('/offres/{id<\d+>}/reserver', methods: ['POST'])]
    public function reserver(int $id, #[CurrentUser] User $user): JsonResponse
    {
        return $this->json($this->presenter->reservation($this->service->reserver($user, $id)), 201);
    }

    /** F3.7 – historique du bénéficiaire. */
    #[Route('/reservations', methods: ['GET'])]
    public function mesReservations(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $liste = $this->reservations->findByBeneficiaire($user, StatutReservation::tryFrom((string) $request->query->get('statut')));

        return $this->json(array_map(fn (Reservation $r) => $this->presenter->reservation($r), $liste));
    }

    /** Espace restaurant : réservations reçues. */
    #[Route('/reservations/recues', methods: ['GET'])]
    public function recues(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $this->denyAccessUnlessGranted(Roles::RESTAURANT);
        $etab = $user->getEtablissement() ?? throw new NotFoundHttpException();
        $liste = $this->reservations->findByEtablissement($etab, StatutReservation::tryFrom((string) $request->query->get('statut')));

        return $this->json(array_map(fn (Reservation $r) => $this->presenter->reservation($r, true), $liste));
    }

    /** F4.2 / F4.3 / F4.4 – le donateur saisit ou scanne le code. Corps : {"code": "ABCD2345"} */
    #[Route('/reservations/valider-retrait', methods: ['POST'])]
    public function validerRetrait(#[CurrentUser] User $user, #[MapRequestPayload] CodeRetraitDto $dto): JsonResponse
    {
        $this->denyAccessUnlessGranted(Roles::RESTAURANT);

        $reservation = $this->service->validerRetrait($user, $dto->code);

        return $this->json($this->presenter->reservation($reservation, true) + ['attestation' => [
            'emisePar' => 'FoodLoop',
            'reference' => \sprintf('FL-%06d', $reservation->getId()),
            'date' => $reservation->getDateRetrait()?->format(\DATE_ATOM),
            'usageUnique' => true,
        ]]);
    }

    #[Route('/reservations/{id<\d+>}', methods: ['GET'])]
    public function detail(Reservation $reservation, #[CurrentUser] User $user): JsonResponse
    {
        $this->verifierAcces($reservation, $user);
        $donateur = $reservation->getOffre()->getEtablissement()->getUser() === $user;

        return $this->json($this->presenter->reservation($reservation, $donateur));
    }

    /** F3.6 */
    #[Route('/reservations/{id<\d+>}/annuler', methods: ['POST'])]
    public function annuler(Reservation $reservation, #[CurrentUser] User $user): JsonResponse
    {
        return $this->json($this->presenter->reservation($this->service->annuler($user, $reservation)));
    }

    /**
     * QR code PNG de la réservation. Il encode une URL opaque (/r/<jeton>) : aucune donnée lisible, étiquette « FoodLoop ».
     * Le retrait n'est validé qu'une seule fois, par le commerçant (RG8).
     */
    #[Route('/reservations/{id<\d+>}/qr', methods: ['GET'])]
    public function qr(Reservation $reservation, #[CurrentUser] User $user, Request $request, EntityManagerInterface $em): Response
    {
        if ($reservation->getBeneficiaire() !== $user) {
            throw $this->createAccessDeniedException();
        }
        if ($reservation->genererQrTokenSiAbsent()) { // anciennes réservations
            $em->flush();
        }
        $url = $request->getSchemeAndHttpHost().'/r/'.$reservation->getQrToken();
        try {
            $result = (new Builder(writer: new PngWriter(), data: $url, size: 300, margin: 10, labelText: 'FoodLoop'))->build();
        } catch (\Throwable) { // police/FreeType absente : QR sans étiquette plutôt qu'une erreur
            $result = (new Builder(writer: new PngWriter(), data: $url, size: 300, margin: 10))->build();
        }

        return new Response($result->getString(), 200, ['Content-Type' => $result->getMimeType(), 'Cache-Control' => 'no-store']);
    }

    private function verifierAcces(Reservation $r, User $user): void
    {
        $estBeneficiaire = $r->getBeneficiaire() === $user;
        $estDonateur = $r->getOffre()->getEtablissement()->getUser() === $user;
        if (!$estBeneficiaire && !$estDonateur && !$user->isAdmin()) {
            throw $this->createAccessDeniedException();
        }
    }
}
