<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservation')]
#[ORM\Index(name: 'idx_resa_statut', columns: ['statut', 'date_retrait'])]
#[ORM\HasLifecycleCallbacks]
class Reservation
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Offre $offre = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $beneficiaire = null;

    /** Code de retrait unique, à usage unique (RG8). */
    #[ORM\Column(length: 12, unique: true)]
    private ?string $codeRetrait = null;

    #[ORM\Column]
    private float $quantite = 0;

    #[ORM\Column]
    private float $montant = 0;

    /** Part du montant payé qui revient à FoodLoop (frais de service). Le commerçant reçoit montant - frais. */
    #[ORM\Column(options: ['default' => 0])]
    private float $fraisFoodloop = 0;

    /** Jeton opaque contenu dans le QR code : aucune donnée métier lisible, usage unique (RG8). */
    #[ORM\Column(length: 64, unique: true, nullable: true)]
    private ?string $qrToken = null;

    #[ORM\Column(length: 20, enumType: StatutReservation::class)]
    private StatutReservation $statut = StatutReservation::ACTIVE;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateReservation = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateRetrait = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $rappelEnvoye = false;

    public function __construct()
    {
        $this->dateReservation = new \DateTimeImmutable();
        $this->qrToken = bin2hex(random_bytes(16));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOffre(): ?Offre
    {
        return $this->offre;
    }

    public function setOffre(?Offre $offre): static
    {
        $this->offre = $offre;

        return $this;
    }

    public function getBeneficiaire(): ?User
    {
        return $this->beneficiaire;
    }

    public function setBeneficiaire(?User $beneficiaire): static
    {
        $this->beneficiaire = $beneficiaire;

        return $this;
    }

    public function getCodeRetrait(): ?string
    {
        return $this->codeRetrait;
    }

    public function setCodeRetrait(string $code): static
    {
        $this->codeRetrait = $code;

        return $this;
    }

    public function getQrToken(): ?string
    {
        return $this->qrToken;
    }

    /** Pour les anciennes réservations créées avant l'introduction du jeton. */
    public function genererQrTokenSiAbsent(): bool
    {
        if (null !== $this->qrToken) {
            return false;
        }
        $this->qrToken = bin2hex(random_bytes(16));

        return true;
    }

    public function getFraisFoodloop(): float
    {
        return $this->fraisFoodloop;
    }

    public function setFraisFoodloop(float $frais): static
    {
        $this->fraisFoodloop = $frais;

        return $this;
    }

    /** Montant net reversé au commerçant. */
    public function getMontantNet(): float
    {
        return round($this->montant - $this->fraisFoodloop, 2);
    }

    public function getQuantite(): float
    {
        return $this->quantite;
    }

    public function setQuantite(float $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getMontant(): float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): static
    {
        $this->montant = $montant;

        return $this;
    }

    public function getStatut(): StatutReservation
    {
        return $this->statut;
    }

    public function setStatut(StatutReservation $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDateReservation(): ?\DateTimeImmutable
    {
        return $this->dateReservation;
    }

    public function getDateRetrait(): ?\DateTimeImmutable
    {
        return $this->dateRetrait;
    }

    public function setDateRetrait(?\DateTimeImmutable $d): static
    {
        $this->dateRetrait = $d;

        return $this;
    }

    public function isRappelEnvoye(): bool
    {
        return $this->rappelEnvoye;
    }

    public function setRappelEnvoye(bool $v): static
    {
        $this->rappelEnvoye = $v;

        return $this;
    }

    public function estActive(): bool
    {
        return StatutReservation::ACTIVE === $this->statut;
    }

    public function estDansCreneau(?\DateTimeImmutable $now = null): bool
    {
        $now ??= new \DateTimeImmutable();

        return $now >= $this->offre->getDebutCreneau() && $now <= $this->offre->getFinCreneau();
    }

    public function annuler(): static
    {
        $this->statut = StatutReservation::ANNULEE;

        return $this;
    }

    public function validerRetrait(): static
    {
        $this->statut = StatutReservation::RECUPEREE;
        $this->dateRetrait = new \DateTimeImmutable();

        return $this;
    }
}
