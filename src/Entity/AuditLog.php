<?php

namespace App\Entity;

use App\Repository\AuditLogRepository;
use Doctrine\ORM\Mapping as ORM;

/** Journal d'audit des actions d'administration (traçabilité : qui a fait quoi, quand, depuis quelle IP). */
#[ORM\Entity(repositoryClass: AuditLogRepository::class)]
#[ORM\Table(name: 'audit_log')]
#[ORM\Index(name: 'idx_audit_date', columns: ['created_at'])]
class AuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $acteur = null;

    #[ORM\Column(length: 10)]
    private string $methode;

    #[ORM\Column(length: 255)]
    private string $chemin;

    #[ORM\Column(type: 'smallint')]
    private int $statutHttp;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ip = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(?User $acteur, string $methode, string $chemin, int $statutHttp, ?string $ip)
    {
        $this->acteur = $acteur;
        $this->methode = $methode;
        $this->chemin = mb_substr($chemin, 0, 255);
        $this->statutHttp = $statutHttp;
        $this->ip = $ip;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getActeur(): ?User
    {
        return $this->acteur;
    }

    public function getMethode(): string
    {
        return $this->methode;
    }

    public function getChemin(): string
    {
        return $this->chemin;
    }

    public function getStatutHttp(): int
    {
        return $this->statutHttp;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
