<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\ContratService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
final class ContratController extends AbstractController
{
    /** Contrat applicable à mon profil (clauses, version, état d'acceptation). */
    #[Route('/contrat', methods: ['GET'])]
    public function contrat(#[CurrentUser] User $user, ContratService $contrats): JsonResponse
    {
        return $this->json($contrats->pour($user));
    }

    /** J'accepte la version courante du contrat (date et version enregistrées). */
    #[Route('/me/contrat/accepter', methods: ['POST'])]
    public function accepter(#[CurrentUser] User $user, ContratService $contrats, EntityManagerInterface $em): JsonResponse
    {
        $user->accepterContrat(ContratService::VERSION);
        $em->flush();

        return $this->json($contrats->pour($user));
    }
}
