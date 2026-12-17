<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Enum\CategorieOffre;
use App\Enum\StatutOffre;
use App\Enum\StatutReservation;
use App\Enum\TypeOffre;
use App\Enum\Unite;
use App\Repository\OffreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OffreRepository::class)]
#[ORM\Table(name: 'offre')]
#[ORM\Index(name: 'idx_offre_statut_exp', columns: ['statut', 'date_expiration'])]
#[ORM\HasLifecycleCallbacks]
class Offre
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'offres')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Etablissement $etablissement = null;

    #[ORM\Column(length: 150)]
    private ?string $titre = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 30, enumType: CategorieOffre::class)]
    private CategorieOffre $categorie = CategorieOffre::AUTRE;

    #[ORM\Column]
    private float $quantite = 1;

    #[ORM\Column(length: 10, enumType: Unite::class)]
    private Unite $unite = Unite::PORTION;

    #[ORM\Column(length: 10, enumType: TypeOffre::class)]
    private TypeOffre $type = TypeOffre::DON;

    #[ORM\Column]
    private float $prix = 0;

    /** Valeur marchande initiale (sert au calcul du montant économisé). */
    #[ORM\Column(nullable: true)]
    private ?float $valeurInitiale = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $datePublication = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateExpiration = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $debutCreneau = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $finCreneau = null;

    #[ORM\Column(length: 20, enumType: StatutOffre::class)]
    private StatutOffre $statut = StatutOffre::DISPONIBLE;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    /** @var string[] */
    #[ORM\Column(type: 'json')]
    private array $allergenes = [];

    #[ORM\Column(options: ['default' => false])]
    private bool $reserveeAuxAssociations = false;

    /** Alerte « offre proche de l'expiration » déjà envoyée au donateur. */
    #[ORM\Column(options: ['default' => false])]
    private bool $alerteExpirationEnvoyee = false;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'offre', targetEntity: Reservation::class)]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
        $this->datePublication = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtablissement(): ?Etablissement
    {
        return $this->etablissement;
    }

    public function setEtablissement(?Etablissement $etablissement): static
    {
        $this->etablissement = $etablissement;

        return $this;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCategorie(): CategorieOffre
    {
        return $this->categorie;
    }

    public function setCategorie(CategorieOffre $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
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

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function setUnite(Unite $unite): static
    {
        $this->unite = $unite;

        return $this;
    }

    public function getType(): TypeOffre
    {
        return $this->type;
    }

    public function setType(TypeOffre $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getValeurInitiale(): ?float
    {
        return $this->valeurInitiale;
    }

    public function setValeurInitiale(?float $valeurInitiale): static
    {
        $this->valeurInitiale = $valeurInitiale;

        return $this;
    }

    public function getDatePublication(): ?\DateTimeImmutable
    {
        return $this->datePublication;
    }

    public function setDatePublication(\DateTimeImmutable $d): static
    {
        $this->datePublication = $d;

        return $this;
    }

    public function getDateExpiration(): ?\DateTimeImmutable
    {
        return $this->dateExpiration;
    }

    public function setDateExpiration(\DateTimeImmutable $d): static
    {
        $this->dateExpiration = $d;

        return $this;
    }

    public function getDebutCreneau(): ?\DateTimeImmutable
    {
        return $this->debutCreneau;
    }

    public function setDebutCreneau(\DateTimeImmutable $d): static
    {
        $this->debutCreneau = $d;

        return $this;
    }

    public function getFinCreneau(): ?\DateTimeImmutable
    {
        return $this->finCreneau;
    }

    public function setFinCreneau(\DateTimeImmutable $d): static
    {
        $this->finCreneau = $d;

        return $this;
    }

    public function getStatut(): StatutOffre
    {
        return $this->statut;
    }

    public function setStatut(StatutOffre $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    /** @return string[] */
    public function getAllergenes(): array
    {
        return $this->allergenes;
    }

    /** @param string[] $allergenes */
    public function setAllergenes(array $allergenes): static
    {
        $this->allergenes = array_values($allergenes);

        return $this;
    }

    public function isReserveeAuxAssociations(): bool
    {
        return $this->reserveeAuxAssociations;
    }

    public function setReserveeAuxAssociations(bool $v): static
    {
        $this->reserveeAuxAssociations = $v;

        return $this;
    }

    public function isAlerteExpirationEnvoyee(): bool
    {
        return $this->alerteExpirationEnvoyee;
    }

    public function setAlerteExpirationEnvoyee(bool $v): static
    {
        $this->alerteExpirationEnvoyee = $v;

        return $this;
    }

    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function getReservationActive(): ?Reservation
    {
        foreach ($this->reservations as $reservation) {
            if (StatutReservation::ACTIVE === $reservation->getStatut()) {
                return $reservation;
            }
        }

        return null;
    }

    public function estExpiree(?\DateTimeImmutable $now = null): bool
    {
        return $this->dateExpiration <= ($now ?? new \DateTimeImmutable());
    }

    /** RG1 : DISPONIBLE et non expirée. */
    public function estReservable(?\DateTimeImmutable $now = null): bool
    {
        return StatutOffre::DISPONIBLE === $this->statut
            && !$this->isDeleted()
            && !$this->estExpiree($now);
    }

    public function masquer(): static
    {
        $this->statut = StatutOffre::MASQUEE;

        return $this;
    }

    /** Montant dû pour la totalité de l'offre. */
    public function montantTotal(): float
    {
        return TypeOffre::VENTE === $this->type ? round($this->prix * $this->quantite, 2) : 0.0;
    }
}
