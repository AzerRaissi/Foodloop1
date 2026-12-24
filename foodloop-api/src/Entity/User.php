<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Enum\StatutUser;
use App\Repository\UserRepository;
use App\Security\Roles;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column]
    private ?string $motDePasse = null;

    /** @var string[] */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(length: 120)]
    private ?string $nom = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $telephone = null;

    #[ORM\Column(length: 20, enumType: StatutUser::class)]
    private StatutUser $statut = StatutUser::ACTIF;

    #[ORM\Column(options: ['default' => false])]
    private bool $consentementRgpd = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $consentementAt = null;

    /** Hash SHA-256 du jeton de réinitialisation du mot de passe. */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $tokenReinitialisation = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $tokenReinitialisationExpireLe = null;

    /** Essais erronés du code de sécurité (le code est invalidé au bout de 5). */
    #[ORM\Column(type: 'smallint', options: ['default' => 0])]
    private int $tentativesReinitialisation = 0;

    /** Version du contrat FoodLoop accepté et date d'acceptation. */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $contratVersion = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $contratAccepteLe = null;

    /** Photo de profil (chemin public, ex. /uploads/avatars/abc.jpg). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatar = null;

    /** Jeton de notification push Expo (application mobile). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $expoToken = null;

    #[ORM\OneToOne(mappedBy: 'user', cascade: ['persist', 'remove'])]
    private ?Etablissement $etablissement = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getPassword(): ?string
    {
        return $this->motDePasse;
    }

    public function setPassword(string $hash): static
    {
        $this->motDePasse = $hash;

        return $this;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    /** @param string[] $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function hasRole(string $role): bool
    {
        return \in_array($role, $this->getRoles(), true);
    }

    public function isAssociation(): bool
    {
        return $this->hasRole(Roles::ASSOCIATION);
    }

    public function isRestaurant(): bool
    {
        return $this->hasRole(Roles::RESTAURANT);
    }

    public function isClient(): bool
    {
        return $this->hasRole(Roles::CLIENT);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Roles::ADMIN);
    }

    public function eraseCredentials(): void
    {
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getStatut(): StatutUser
    {
        return $this->statut;
    }

    public function setStatut(StatutUser $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function valider(): static
    {
        $this->statut = StatutUser::ACTIF;

        return $this;
    }

    public function refuser(): static
    {
        $this->statut = StatutUser::REFUSE;

        return $this;
    }

    public function suspendre(): static
    {
        $this->statut = StatutUser::SUSPENDU;

        return $this;
    }

    public function isActif(): bool
    {
        return StatutUser::ACTIF === $this->statut && !$this->isDeleted();
    }

    public function isConsentementRgpd(): bool
    {
        return $this->consentementRgpd;
    }

    public function getConsentementAt(): ?\DateTimeImmutable
    {
        return $this->consentementAt;
    }

    public function setConsentementRgpd(bool $consentement): static
    {
        $this->consentementRgpd = $consentement;
        $this->consentementAt = $consentement ? new \DateTimeImmutable() : null;

        return $this;
    }

    public function getTokenReinitialisation(): ?string
    {
        return $this->tokenReinitialisation;
    }

    public function getTokenReinitialisationExpireLe(): ?\DateTimeImmutable
    {
        return $this->tokenReinitialisationExpireLe;
    }

    public function setTokenReinitialisation(?string $hash, ?\DateTimeImmutable $expireLe): static
    {
        $this->tokenReinitialisation = $hash;
        $this->tokenReinitialisationExpireLe = $expireLe;
        $this->tentativesReinitialisation = 0;

        return $this;
    }

    public function getTentativesReinitialisation(): int
    {
        return $this->tentativesReinitialisation;
    }

    public function incrementerTentativesReinitialisation(): static
    {
        ++$this->tentativesReinitialisation;

        return $this;
    }

    public function getContratVersion(): ?string
    {
        return $this->contratVersion;
    }

    public function getContratAccepteLe(): ?\DateTimeImmutable
    {
        return $this->contratAccepteLe;
    }

    public function accepterContrat(string $version): static
    {
        $this->contratVersion = $version;
        $this->contratAccepteLe = new \DateTimeImmutable();

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getExpoToken(): ?string
    {
        return $this->expoToken;
    }

    public function setExpoToken(?string $expoToken): static
    {
        $this->expoToken = $expoToken;

        return $this;
    }

    public function getEtablissement(): ?Etablissement
    {
        return $this->etablissement;
    }

    public function setEtablissement(?Etablissement $etablissement): static
    {
        $this->etablissement = $etablissement;
        $etablissement?->setUser($this);

        return $this;
    }

    /** Anonymisation (droit à l'effacement RGPD). */
    public function anonymiser(): static
    {
        $this->email = \sprintf('supprime-%d-%s@anonyme.invalid', $this->id, bin2hex(random_bytes(3)));
        $this->nom = 'Utilisateur supprimé';
        $this->telephone = null;
        $this->expoToken = null;
        $this->avatar = null;
        $this->tokenReinitialisation = null;
        $this->tokenReinitialisationExpireLe = null;
        $this->statut = StatutUser::SUSPENDU;
        $this->setIsDeleted(true);

        return $this;
    }
}
