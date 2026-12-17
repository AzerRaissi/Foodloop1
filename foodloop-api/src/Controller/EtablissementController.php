<?php

namespace App\Controller;

use App\Dto\EtablissementDto;
use App\Entity\Etablissement;
use App\Entity\User;
use App\Security\Roles;
use App\Service\ApiPresenter;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
final class EtablissementController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ApiPresenter $presenter,
        private readonly FileUploader $uploader,
    ) {
    }

    /** F3.3 : fiche du commerçant. */
    #[Route('/etablissements/{id<\d+>}', methods: ['GET'])]
    public function fiche(Etablissement $etablissement): JsonResponse
    {
        if ($etablissement->isDeleted() || $etablissement->getUser()->isDeleted()) {
            throw new NotFoundHttpException();
        }

        return $this->json($this->presenter->etablissement($etablissement));
    }

    /** F1.4 : nom, adresse, horaires, géolocalisation. */
    #[Route('/me/etablissement', methods: ['PUT', 'PATCH'])]
    public function modifier(#[CurrentUser] User $user, #[MapRequestPayload] EtablissementDto $dto): JsonResponse
    {
        $etab = $this->monEtablissement($user);
        $etab->setNom(trim($dto->nom))
            ->setAdresse($dto->adresse)
            ->setLatitude($dto->latitude)
            ->setLongitude($dto->longitude)
            ->setHoraires($dto->horaires)
            ->setDescription($dto->description)
            ->setNumeroOfficiel($dto->numeroOfficiel ?? $etab->getNumeroOfficiel());
        if ($dto->type && !$user->isAssociation()) {
            $etab->setType($dto->type);
        }
        $this->em->flush();

        return $this->json($this->presenter->etablissement($etab, true));
    }

    /** multipart/form-data, champ « logo » */
    #[Route('/me/etablissement/logo', methods: ['POST'])]
    public function logo(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $etab = $this->monEtablissement($user);
        $etab->setLogo($this->uploader->uploadImagePublique($request->files->get('logo'), 'logos'));
        $this->em->flush();

        return $this->json($this->presenter->etablissement($etab, true));
    }

    /** F1.5 : justificatif de l'association (privé, visible par l'admin uniquement). */
    #[Route('/me/etablissement/justificatif', methods: ['POST'])]
    public function justificatif(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted(Roles::ASSOCIATION);
        $etab = $this->monEtablissement($user);
        $etab->setJustificatif($this->uploader->uploadDocumentPrive($request->files->get('justificatif'), 'justificatifs'));
        $this->em->flush();

        return $this->json($this->presenter->etablissement($etab, true));
    }

    private function monEtablissement(User $user): Etablissement
    {
        return $user->getEtablissement() ?? throw new NotFoundHttpException('Aucun établissement associé à ce compte.');
    }
}
