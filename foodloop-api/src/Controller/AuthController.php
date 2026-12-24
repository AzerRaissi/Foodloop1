<?php

namespace App\Controller;

use App\Dto\ForgotPasswordDto;
use App\Dto\RegisterDto;
use App\Dto\ResetPasswordDto;
use App\Entity\Etablissement;
use App\Entity\User;
use App\Enum\StatutUser;
use App\Enum\TypeEtablissement;
use App\Repository\UserRepository;
use App\Security\Roles;
use App\Service\ApiPresenter;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * POST /api/auth/login est géré par le firewall (json_login) : {"email": "...", "password": "..."} → {"token": "..."}.
 */
#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ApiPresenter $presenter,
    ) {
    }

    /** F1.1 / F1.5 */
    #[Route('/register', methods: ['POST'])]
    public function register(#[MapRequestPayload] RegisterDto $dto, JWTTokenManagerInterface $jwt): JsonResponse
    {
        if ($this->users->findOneByEmail($dto->email)) {
            throw new ConflictHttpException('Un compte existe déjà avec cet email.');
        }

        $user = (new User())
            ->setEmail($dto->email)
            ->setNom(trim($dto->nom))
            ->setTelephone($dto->telephone)
            ->setConsentementRgpd(true);
        $user->setPassword($this->hasher->hashPassword($user, $dto->password));

        switch ($dto->profil) {
            case 'restaurant':
                $user->setRoles([Roles::RESTAURANT])->setStatut(StatutUser::ACTIF);
                break;
            case 'association':
                // F1.5 : validation par l'administrateur avant toute réservation (RG4)
                $user->setRoles([Roles::ASSOCIATION])->setStatut(StatutUser::EN_ATTENTE);
                break;
            default:
                $user->setRoles([Roles::CLIENT])->setStatut(StatutUser::ACTIF);
        }

        if ('client' !== $dto->profil) {
            $etab = (new Etablissement())
                ->setNom(trim($dto->nomEtablissement))
                ->setType('association' === $dto->profil ? TypeEtablissement::ASSOCIATION : ($dto->typeEtablissement ?? TypeEtablissement::RESTAURANT))
                ->setAdresse($dto->adresse)
                ->setLatitude($dto->latitude)
                ->setLongitude($dto->longitude)
                ->setNumeroOfficiel($dto->numeroOfficiel);
            $user->setEtablissement($etab);
        }

        $this->em->persist($user);
        $this->em->flush();

        return $this->json(['token' => $jwt->create($user), 'user' => $this->presenter->user($user)], 201);
    }

    /** F1.3 – réponse identique que l'email existe ou non (pas d'énumération de comptes). */
    #[Route('/forgot-password', methods: ['POST'])]
    public function forgotPassword(
        #[MapRequestPayload] ForgotPasswordDto $dto,
        MailerInterface $mailer,
        #[Autowire('%app.mail_from%')] string $from,
        #[Autowire('%kernel.secret%')] string $secret,
        #[Autowire('%app.code_securite_minutes%')] int $validiteMin,
    ): JsonResponse {
        $user = $this->users->findOneByEmail($dto->email);
        if ($user && !$user->isDeleted()) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', \STR_PAD_LEFT); // code de sécurité à 6 chiffres
            $user->setTokenReinitialisation(self::hashCode($user->getEmail(), $code, $secret), new \DateTimeImmutable("+{$validiteMin} minutes"));
            $this->em->flush();

            $mailer->send(
                (new Email())
                    ->from($from)
                    ->to($user->getEmail())
                    ->subject('FoodLoop – Réinitialisation du mot de passe')
                    ->text("Bonjour {$user->getNom()},\n\nVotre code de sécurité FoodLoop (valable {$validiteMin} minutes) :\n\n{$code}\n\nNe le communiquez à personne. Si vous n'êtes pas à l'origine de cette demande, ignorez ce message."),
            );
        }

        return $this->json(['message' => 'Si un compte correspond à cet email, un message de réinitialisation a été envoyé.'], 202);
    }

    #[Route('/reset-password', methods: ['POST'])]
    public function resetPassword(#[MapRequestPayload] ResetPasswordDto $dto, #[Autowire('%kernel.secret%')] string $secret): JsonResponse
    {
        $user = $this->users->findOneByEmail($dto->email);
        $expire = $user?->getTokenReinitialisationExpireLe();
        $invalide = new UnprocessableEntityHttpException('Code invalide ou expiré.');
        if (!$user || $user->isDeleted() || !$user->getTokenReinitialisation() || !$expire || $expire < new \DateTimeImmutable()) {
            throw $invalide;
        }
        if ($user->getTentativesReinitialisation() >= 5) { // anti force brute : le code est invalidé
            $user->setTokenReinitialisation(null, null);
            $this->em->flush();
            throw $invalide;
        }
        if (!hash_equals($user->getTokenReinitialisation(), self::hashCode($user->getEmail(), $dto->code, $secret))) {
            $user->incrementerTentativesReinitialisation();
            $this->em->flush();
            throw $invalide;
        }

        $user->setPassword($this->hasher->hashPassword($user, $dto->password));
        $user->setTokenReinitialisation(null, null);
        $this->em->flush();

        return $this->json(['message' => 'Mot de passe mis à jour.']);
    }

    /** Empreinte du code de sécurité, liée à l'email (le code seul ne suffit pas à retrouver un compte). */
    private static function hashCode(string $email, string $code, string $secret): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)).'|'.trim($code), $secret);
    }
}
