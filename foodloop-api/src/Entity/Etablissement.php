<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Enum\TypeEtablissement;
use App\Repository\EtablissementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EtablissementRepository::class)]
#[ORM\Table(name: 'etablissement')]
#[ORM\Index(name: 'idx_etab_geo', columns: ['latitude', 'longitude'])]
#[ORM\HasLifecycleCallbacks]
class Etablissement
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'etablissement')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 150)]
    private ?string $nom = null;

    #[ORM\Column(length: 20, enumType: TypeEtablissement::class)]
    private TypeEtablissement $type = TypeEtablissement::RESTAURANT;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $adresse = null;

    #[ORM\Column(nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $horaires = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logo = null;

    /** Présentation publique de l'établissement (« À propos »). */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    /** RNA / SIRET */
    #[ORM\Column(length: 30, nullable: true)]
    private ?string $numeroOfficiel = null;

    /** Chemin (privé) du justificatif fourni par l'association. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $justificatif = null;

    /** @var Collection<int, Offre> */
    #[ORM\OneToMany(mappedBy: 'etablissement', targetEntity: Offre::class)]
    private Collection $offres;

    public function __construct()
    {
        $this->offres = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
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

    public function getType(): TypeEtablissement
    {
        return $this->type;
    }

    public function setType(TypeEtablissement $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getHoraires(): ?string
    {
        return $this->horaires;
    }

    public function setHoraires(?string $horaires): static
    {
        $this->horaires = $horaires;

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

    public function getLogo(): ?string
    {
        return $this->logo;
    }

    public function setLogo(?string $logo): static
    {
        $this->logo = $logo;

        return $this;
    }

    public function getNumeroOfficiel(): ?string
    {
        return $this->numeroOfficiel;
    }

    public function setNumeroOfficiel(?string $numeroOfficiel): static
    {
        $this->numeroOfficiel = $numeroOfficiel;

        return $this;
    }

    public function getJustificatif(): ?string
    {
        return $this->justificatif;
    }

    public function setJustificatif(?string $justificatif): static
    {
        $this->justificatif = $justificatif;

        return $this;
    }

    /** @return Collection<int, Offre> */
    public function getOffres(): Collection
    {
        return $this->offres;
    }

    public function aUnePosition(): bool
    {
        return null !== $this->latitude && null !== $this->longitude;
    }

    /** Distance en km (formule de Haversine), null si pas de coordonnées. */
    public function distanceDe(float $lat, float $lng): ?float
    {
        if (!$this->aUnePosition()) {
            return null;
        }
        $r = 6371.0;
        $dLat = deg2rad($lat - $this->latitude);
        $dLng = deg2rad($lng - $this->longitude);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($this->latitude)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }
}
