<?php

namespace App\Controller;

use App\Dto\AvisDto;
use App\Entity\Avis;
use App\Entity\Etablissement;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\AvisRepository;
use App\Service\AvisService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
final class AvisController extends AbstractController
{
    public function __construct(private readonly AvisService $service, private readonly AvisRepository $repo)
    {
    }

    #[Route('/reservations/{id<\d+>}/avis', methods: ['POST'])]
    public function noter(Reservation $reservation, #[CurrentUser] User $user, #[MapRequestPayload] AvisDto $dto): JsonResponse
    {
        return $this->json($this->vue($this->service->noter($user, $reservation, $dto)), 201);
    }

    /** Avis publics d'un commerçant + note moyenne. Query : page, limit */
    #[Route('/etablissements/{id<\d+>}/avis', methods: ['GET'])]
    public function liste(Etablissement $etablissement, Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(50, max(1, $request->query->getInt('limit', 10)));
        $qb = $this->repo->parEtablissementQuery($etablissement)->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
        $paginator = new Paginator($qb, true);

        return $this->json([
            'resume' => $this->repo->resume($etablissement),
            'items' => array_map($this->vue(...), iterator_to_array($paginator)),
            'page' => $page,
            'limit' => $limit,
            'total' => \count($paginator),
        ]);
    }

    private function vue(Avis $a): array
    {
        return [
            'id' => $a->getId(),
            'note' => $a->getNote(),
            'commentaire' => $a->getCommentaire(),
            'auteur' => $a->getAuteur()->getNom(),
            'date' => $a->getCreatedAt()?->format(\DATE_ATOM),
        ];
    }
}
