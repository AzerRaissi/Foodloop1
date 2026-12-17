<?php

namespace App\Controller;

use App\Dto\ExpoTokenDto;
use App\Dto\UpdateProfileDto;
use App\Entity\User;
use App\Repository\ReservationRepository;
use App\Service\ApiPresenter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me')]
final class ProfilController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ApiPresenter $presenter,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json($this->presenter->user($user));
    }

    /** F1.4 */
    #[Route('', methods: ['PUT', 'PATCH'])]
    public function update(#[CurrentUser] User $user, #[MapRequestPayload] UpdateProfileDto $dto): JsonResponse
    {
        $user->setNom(trim($dto->nom))->setTelephone($dto->telephone);
        $this->em->flush();

        return $this->json($this->presenter->user($user));
    }

    /** L'app mobile enregistre le jeton Expo pour recevoir les push. */
    #[Route('/expo-token', methods: ['PUT'])]
    public function expoToken(#[CurrentUser] User $user, #[MapRequestPayload] ExpoTokenDto $dto): JsonResponse
    {
        $user->setExpoToken($dto->expoToken);
        $this->em->flush();

        return $this->json(['ok' => true]);
    }

    /** RGPD : droit d'accès – export des données personnelles. */
    #[Route('/export', methods: ['GET'])]
    public function export(#[CurrentUser] User $user, ReservationRepository $reservations): JsonResponse
    {
        return $this->json([
            'profil' => $this->presenter->user($user),
            'reservations' => array_map(fn ($r) => $this->presenter->reservation($r), $reservations->findByBeneficiaire($user)),
            'exporteLe' => (new \DateTimeImmutable())->format(\DATE_ATOM),
        ]);
    }

    /** RGPD : droit à l'effacement (anonymisation, les statistiques agrégées sont conservées). */
    #[Route('', methods: ['DELETE'])]
    public function supprimer(#[CurrentUser] User $user): Response
    {
        $user->anonymiser();
        $this->em->flush();

        return new Response(null, 204);
    }
}
