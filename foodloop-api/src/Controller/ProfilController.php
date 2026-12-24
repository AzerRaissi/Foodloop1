<?php

namespace App\Controller;

use App\Dto\ChangePasswordDto;
use App\Dto\ExpoTokenDto;
use App\Dto\UpdateProfileDto;
use App\Entity\User;
use App\Repository\ReservationRepository;
use App\Service\ApiPresenter;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me')]
final class ProfilController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ApiPresenter $presenter,
        private readonly FileUploader $uploader,
        private readonly UserPasswordHasherInterface $hasher,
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

    /** Photo de profil – multipart/form-data, champ « avatar » (jpg, png, webp, 5 Mo max). */
    #[Route('/avatar', methods: ['POST'])]
    public function avatar(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $user->setAvatar($this->uploader->uploadImagePublique($request->files->get('avatar'), 'avatars'));
        $this->em->flush();

        return $this->json($this->presenter->user($user));
    }

    #[Route('/avatar', methods: ['DELETE'])]
    public function supprimerAvatar(#[CurrentUser] User $user): JsonResponse
    {
        $user->setAvatar(null);
        $this->em->flush();

        return $this->json($this->presenter->user($user));
    }

    /** Changement de mot de passe (le mot de passe actuel est exigé). */
    #[Route('/password', methods: ['POST'])]
    public function motDePasse(#[CurrentUser] User $user, #[MapRequestPayload] ChangePasswordDto $dto): JsonResponse
    {
        if (!$this->hasher->isPasswordValid($user, $dto->actuel)) {
            throw new UnprocessableEntityHttpException('Le mot de passe actuel est incorrect.');
        }
        $user->setPassword($this->hasher->hashPassword($user, $dto->nouveau));
        $this->em->flush();

        return $this->json(['ok' => true]);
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
