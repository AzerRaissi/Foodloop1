<?php

namespace App\Controller;

use App\Dto\OffreDto;
use App\Entity\Offre;
use App\Entity\User;
use App\Enum\CategorieOffre;
use App\Enum\StatutOffre;
use App\Enum\TypeOffre;
use App\Repository\OffreRepository;
use App\Security\OffreVoter;
use App\Security\Roles;
use App\Service\ApiPresenter;
use App\Service\FileUploader;
use App\Service\OffreService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
final class OffreController extends AbstractController
{
    public function __construct(
        private readonly OffreRepository $offres,
        private readonly OffreService $service,
        private readonly ApiPresenter $presenter,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * F3.1 / F3.2 – catalogue paginé.
     * Query : q, categorie, type, prixMax, creneauDebut, creneauFin (ISO 8601), lat, lng, rayon (km), page, limit.
     */
    #[Route('/offres', methods: ['GET'])]
    public function catalogue(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $q = $request->query;
        $page = max(1, $q->getInt('page', 1));
        $limit = min(50, max(1, $q->getInt('limit', 20)));

        $lat = $q->has('lat') ? (float) $q->get('lat') : null;
        $lng = $q->has('lng') ? (float) $q->get('lng') : null;
        $rayon = $q->has('rayon') ? max(0.1, (float) $q->get('rayon')) : null;
        $geo = null !== $lat && null !== $lng;

        $filtres = [
            'q' => trim((string) $q->get('q', '')) ?: null,
            'categorie' => CategorieOffre::tryFrom((string) $q->get('categorie')),
            'type' => TypeOffre::tryFrom((string) $q->get('type')),
            'prixMax' => $q->has('prixMax') ? (float) $q->get('prixMax') : null,
            'creneauDebut' => $this->date($q->get('creneauDebut')),
            'creneauFin' => $this->date($q->get('creneauFin')),
        ];
        if ($geo && $rayon) {
            $filtres += ['lat' => $lat, 'lng' => $lng, 'rayon' => $rayon];
        }

        $qb = $this->offres->catalogueQuery($filtres, $user->isAssociation() || $user->isAdmin());

        if ($geo) {
            // distance exacte calculée en PHP, tri par proximité
            $resultats = [];
            foreach ($qb->setMaxResults(500)->getQuery()->getResult() as $offre) {
                $d = $offre->getEtablissement()->distanceDe($lat, $lng);
                if (null !== $rayon && (null === $d || $d > $rayon)) {
                    continue;
                }
                $resultats[] = [$offre, $d];
            }
            usort($resultats, static fn ($a, $b) => ($a[1] ?? \INF) <=> ($b[1] ?? \INF));
            $total = \count($resultats);
            $items = array_map(
                fn ($p) => $this->presenter->offre($p[0], $p[1]),
                \array_slice($resultats, ($page - 1) * $limit, $limit),
            );
        } else {
            $qb->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
            $paginator = new Paginator($qb, false);
            $total = \count($paginator);
            $items = array_map(fn (Offre $o) => $this->presenter->offre($o), iterator_to_array($paginator));
        }

        return $this->json([
            'items' => $items,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => (int) ceil($total / $limit),
        ]);
    }

    /** F2.4 : mes offres avec leur statut (restaurant). */
    #[Route('/mes-offres', methods: ['GET'])]
    public function mesOffres(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $this->denyAccessUnlessGranted(Roles::RESTAURANT);
        $etab = $user->getEtablissement() ?? throw new NotFoundHttpException('Aucun établissement.');
        $liste = $this->offres->findByEtablissement($etab, StatutOffre::tryFrom((string) $request->query->get('statut')));

        return $this->json(array_map(fn (Offre $o) => $this->presenter->offre($o), $liste));
    }

    /** F3.3 */
    #[Route('/offres/{id<\d+>}', methods: ['GET'])]
    public function detail(Offre $offre, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $estProprietaire = $offre->getEtablissement()->getUser() === $user;
        if ($offre->isDeleted() || (!$estProprietaire && !$user->isAdmin() && !\in_array($offre->getStatut(), [StatutOffre::DISPONIBLE, StatutOffre::RESERVEE], true))) {
            throw new NotFoundHttpException('Offre introuvable.');
        }

        $lat = $request->query->has('lat') ? (float) $request->query->get('lat') : null;
        $lng = $request->query->has('lng') ? (float) $request->query->get('lng') : null;
        $distance = (null !== $lat && null !== $lng) ? $offre->getEtablissement()->distanceDe($lat, $lng) : null;

        return $this->json($this->presenter->offre($offre, $distance, true));
    }

    /** F2.1 */
    #[Route('/offres', methods: ['POST'])]
    public function creer(#[CurrentUser] User $user, #[MapRequestPayload] OffreDto $dto): JsonResponse
    {
        $this->denyAccessUnlessGranted(Roles::RESTAURANT);

        return $this->json($this->presenter->offre($this->service->creer($user, $dto)), 201);
    }

    /** F2.2 – RG3 / RG7 via le Voter. */
    #[Route('/offres/{id<\d+>}', methods: ['PUT', 'PATCH'])]
    public function modifier(Offre $offre, #[MapRequestPayload] OffreDto $dto): JsonResponse
    {
        $this->denyAccessUnlessGranted(OffreVoter::EDIT, $offre);

        return $this->json($this->presenter->offre($this->service->modifier($offre, $dto)));
    }

    #[Route('/offres/{id<\d+>}', methods: ['DELETE'])]
    public function supprimer(Offre $offre): Response
    {
        $this->denyAccessUnlessGranted(OffreVoter::DELETE, $offre);
        $this->service->supprimer($offre);

        return new Response(null, 204);
    }

    /** F2.3 */
    #[Route('/offres/{id<\d+>}/dupliquer', methods: ['POST'])]
    public function dupliquer(Offre $offre): JsonResponse
    {
        $this->denyAccessUnlessGranted(OffreVoter::DUPLICATE, $offre);

        return $this->json($this->presenter->offre($this->service->dupliquer($offre)), 201);
    }

    /** multipart/form-data, champ « photo » */
    #[Route('/offres/{id<\d+>}/photo', methods: ['POST'])]
    public function photo(Offre $offre, Request $request, FileUploader $uploader): JsonResponse
    {
        $this->denyAccessUnlessGranted(OffreVoter::EDIT, $offre);
        $offre->setPhoto($uploader->uploadImagePublique($request->files->get('photo'), 'offres'));
        $this->em->flush();

        return $this->json($this->presenter->offre($offre));
    }

    private function date(mixed $valeur): ?\DateTimeImmutable
    {
        if (!$valeur) {
            return null;
        }
        try {
            return new \DateTimeImmutable((string) $valeur);
        } catch (\Exception) {
            return null;
        }
    }
}
