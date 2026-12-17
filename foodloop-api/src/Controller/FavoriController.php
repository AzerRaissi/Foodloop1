<?php

namespace App\Controller;

use App\Entity\Etablissement;
use App\Entity\Favori;
use App\Entity\User;
use App\Repository\FavoriRepository;
use App\Service\ApiPresenter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
final class FavoriController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FavoriRepository $favoris,
        private readonly ApiPresenter $presenter,
    ) {
    }

    #[Route('/me/favoris', methods: ['GET'])]
    public function liste(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(array_map(fn (Favori $f) => $this->presenter->etablissement($f->getEtablissement()), $this->favoris->parUser($user)));
    }

    /** Idempotent : ajouter deux fois le même favori ne crée pas de doublon. */
    #[Route('/etablissements/{id<\d+>}/favori', methods: ['PUT'])]
    public function ajouter(Etablissement $etablissement, #[CurrentUser] User $user): JsonResponse
    {
        if (!$this->favoris->trouver($user, $etablissement)) {
            $this->em->persist(new Favori($user, $etablissement));
            $this->em->flush();
        }

        return $this->json(['favori' => true]);
    }

    #[Route('/etablissements/{id<\d+>}/favori', methods: ['DELETE'])]
    public function retirer(Etablissement $etablissement, #[CurrentUser] User $user): Response
    {
        if ($f = $this->favoris->trouver($user, $etablissement)) {
            $this->em->remove($f);
            $this->em->flush();
        }

        return new Response(null, 204);
    }
}
