<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Service\ApiPresenter;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/notifications')]
final class NotificationController extends AbstractController
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly ApiPresenter $presenter,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function liste(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(50, max(1, $request->query->getInt('limit', 20)));
        $qb = $this->notifications->queryForUser($user, $request->query->getBoolean('nonLues'))
            ->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
        $paginator = new Paginator($qb, false);

        return $this->json([
            'items' => array_map(fn (Notification $n) => $this->presenter->notification($n), iterator_to_array($paginator)),
            'page' => $page,
            'total' => \count($paginator),
            'nonLues' => $this->notifications->countNonLues($user),
        ]);
    }

    #[Route('/non-lues/count', methods: ['GET'])]
    public function compteur(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(['nonLues' => $this->notifications->countNonLues($user)]);
    }

    #[Route('/tout-lire', methods: ['POST'])]
    public function toutLire(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(['marquees' => $this->notifications->marquerToutesLues($user)]);
    }

    #[Route('/{id<\d+>}/lire', methods: ['POST'])]
    public function lire(Notification $notification, #[CurrentUser] User $user): JsonResponse
    {
        if ($notification->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }
        $notification->setIsRead(true);
        $this->em->flush();

        return $this->json($this->presenter->notification($notification));
    }
}
