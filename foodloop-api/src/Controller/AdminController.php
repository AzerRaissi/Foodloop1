<?php

namespace App\Controller;

use App\Entity\Offre;
use App\Entity\Reservation;
use App\Entity\Signalement;
use App\Entity\User;
use App\Enum\StatutOffre;
use App\Enum\StatutReservation;
use App\Enum\StatutSignalement;
use App\Enum\StatutUser;
use App\Repository\OffreRepository;
use App\Repository\ReservationRepository;
use App\Repository\SignalementRepository;
use App\Repository\UserRepository;
use App\Service\ApiPresenter;
use App\Service\FileUploader;
use App\Service\NotificationService;
use App\Service\OffreService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Espace administrateur (accès ROLE_ADMIN via access_control : ^/api/admin). */
#[Route('/api/admin')]
final class AdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ApiPresenter $presenter,
        private readonly NotificationService $notifications,
    ) {
    }

    /** Query : q, role (ROLE_ASSOCIATION…), statut, page, limit */
    #[Route('/users', methods: ['GET'])]
    public function users(Request $request, UserRepository $users): JsonResponse
    {
        $qb = $users->adminSearchQuery(
            $request->query->get('q'),
            $request->query->get('role'),
            StatutUser::tryFrom((string) $request->query->get('statut')),
        );

        return $this->paginer($request, $qb, fn (User $u) => $this->presenter->user($u));
    }

    /** Consultation des réservations. Query : q (offre, commerçant, bénéficiaire, id), statut, page, limit */
    #[Route('/reservations', methods: ['GET'], priority: 1)]
    public function reservations(Request $request, ReservationRepository $reservations): JsonResponse
    {
        $qb = $reservations->adminQuery($request->query->get('q'), StatutReservation::tryFrom((string) $request->query->get('statut')));

        return $this->paginer($request, $qb, fn (Reservation $r) => $this->presenter->reservationAdmin($r));
    }

    /** Détails d'une réservation : nom et id de l'offre, commerçant, bénéficiaire, montants, frais. */
    #[Route('/reservations/{id<\d+>}', methods: ['GET'])]
    public function reservationDetail(Reservation $reservation): JsonResponse
    {
        return $this->json($this->presenter->reservationAdmin($reservation));
    }

    #[Route('/users/{id<\d+>}/valider', methods: ['POST'])]
    public function valider(User $user): JsonResponse
    {
        $user->valider();
        $this->em->flush();
        if ($user->isAssociation()) {
            $this->notifications->compteValide($user);
        }

        return $this->json($this->presenter->user($user));
    }

    #[Route('/users/{id<\d+>}/refuser', methods: ['POST'])]
    public function refuser(User $user): JsonResponse
    {
        $user->refuser();
        $this->em->flush();
        if ($user->isAssociation()) {
            $this->notifications->compteRefuse($user);
        }

        return $this->json($this->presenter->user($user));
    }

    #[Route('/users/{id<\d+>}/suspendre', methods: ['POST'])]
    public function suspendre(User $user, #[CurrentUser] User $admin): JsonResponse
    {
        if ($user === $admin) {
            throw new ConflictHttpException('Vous ne pouvez pas suspendre votre propre compte.');
        }
        $user->suspendre();
        $this->em->flush();

        return $this->json($this->presenter->user($user));
    }

    #[Route('/users/{id<\d+>}/reactiver', methods: ['POST'])]
    public function reactiver(User $user): JsonResponse
    {
        $user->valider();
        $this->em->flush();

        return $this->json($this->presenter->user($user));
    }

    /** F1.5 : consultation du justificatif d'une association. */
    #[Route('/users/{id<\d+>}/justificatif', methods: ['GET'])]
    public function justificatif(User $user, FileUploader $uploader): BinaryFileResponse
    {
        $chemin = $user->getEtablissement()?->getJustificatif() ?? throw new NotFoundHttpException('Aucun justificatif.');

        return new BinaryFileResponse($uploader->cheminPrive($chemin));
    }

    /** Modération des offres. Query : statut, q, page, limit */
    #[Route('/offres', methods: ['GET'])]
    public function offres(Request $request, OffreRepository $offres): JsonResponse
    {
        $qb = $offres->adminQuery(StatutOffre::tryFrom((string) $request->query->get('statut')), $request->query->get('q'));

        return $this->paginer($request, $qb, fn (Offre $o) => $this->presenter->offre($o));
    }

    #[Route('/offres/{id<\d+>}/masquer', methods: ['POST'])]
    public function masquer(Offre $offre, OffreService $service): JsonResponse
    {
        if (null !== $offre->getReservationActive()) {
            throw new ConflictHttpException('Une réservation est en cours sur cette offre.');
        }
        $service->masquer($offre);

        return $this->json($this->presenter->offre($offre));
    }

    #[Route('/signalements', methods: ['GET'])]
    public function signalements(Request $request, SignalementRepository $repo): JsonResponse
    {
        $qb = $repo->adminQuery(StatutSignalement::tryFrom((string) $request->query->get('statut')));

        return $this->paginer($request, $qb, fn (Signalement $s) => $this->presenter->signalement($s));
    }

    /** Signalement fondé : l'offre est masquée (si aucune réservation en cours). */
    #[Route('/signalements/{id<\d+>}/traiter', methods: ['POST'])]
    public function traiter(Signalement $s, OffreService $offres): JsonResponse
    {
        $offre = $s->getOffre();
        if (null === $offre->getReservationActive() && StatutOffre::DISPONIBLE === $offre->getStatut()) {
            $offres->masquer($offre);
        }
        $s->traiter();
        $this->em->flush();

        return $this->json($this->presenter->signalement($s));
    }

    #[Route('/signalements/{id<\d+>}/rejeter', methods: ['POST'])]
    public function rejeter(Signalement $s): JsonResponse
    {
        $s->rejeter();
        $this->em->flush();

        return $this->json($this->presenter->signalement($s));
    }

    private function paginer(Request $request, QueryBuilder $qb, callable $map): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(100, max(1, $request->query->getInt('limit', 20)));
        $qb->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
        $paginator = new Paginator($qb, true);

        return $this->json([
            'items' => array_map($map, iterator_to_array($paginator)),
            'page' => $page,
            'limit' => $limit,
            'total' => \count($paginator),
        ]);
    }
}
