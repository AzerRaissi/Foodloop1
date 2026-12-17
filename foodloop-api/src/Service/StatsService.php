<?php

namespace App\Service;

use App\Entity\Etablissement;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Statistiques « déchets évités » calculées par requêtes agrégées (§4.7).
 * Seuls les retraits validés (statut RECUPEREE) sont comptabilisés (RG9).
 * Les coefficients sont paramétrables dans config/services.yaml.
 */
class StatsService
{
    private const FORMATS = [
        'jour' => '%Y-%m-%d',
        'semaine' => '%x-S%v',
        'mois' => '%Y-%m',
        'annee' => '%Y',
    ];

    public function __construct(
        private readonly Connection $db,
        #[Autowire('%app.kg_par_repas%')] private readonly float $kgParRepas,
        #[Autowire('%app.kg_par_piece%')] private readonly float $kgParPiece,
        #[Autowire('%app.co2_par_kg%')] private readonly float $co2ParKg,
    ) {
    }

    /** Portée : restaurant (ses offres), bénéficiaire (ses retraits) ou null (global). */
    public function resume(?Etablissement $etab = null, ?User $beneficiaire = null, ?\DateTimeImmutable $de = null, ?\DateTimeImmutable $a = null): array
    {
        [$where, $params] = $this->filtre($etab, $beneficiaire, $de, $a);
        $row = $this->db->fetchAssociative(
            "SELECT COUNT(r.id) AS nb, COALESCE(SUM({$this->exprKg()}), 0) AS kg,
                    COALESCE(SUM({$this->exprEconomie()}), 0) AS economie
             FROM reservation r JOIN offre o ON o.id = r.offre_id
             WHERE {$where}",
            $params,
        );

        return $this->formater((int) $row['nb'], (float) $row['kg'], (float) $row['economie']);
    }

    /** Frais de service perçus par FoodLoop sur les retraits validés (vue administrateur). */
    public function fraisPlateforme(?\DateTimeImmutable $de = null, ?\DateTimeImmutable $a = null): float
    {
        [$where, $params] = $this->filtre(null, null, $de, $a);

        return round((float) $this->db->fetchOne("SELECT COALESCE(SUM(r.frais_foodloop), 0) FROM reservation r WHERE {$where}", $params), 2);
    }

    /** Évolution par jour / semaine / mois / année sous forme de série. */
    public function evolution(string $granularite = 'mois', ?Etablissement $etab = null, ?User $beneficiaire = null, ?\DateTimeImmutable $de = null, ?\DateTimeImmutable $a = null): array
    {
        $fmt = self::FORMATS[$granularite] ?? self::FORMATS['mois'];
        [$where, $params] = $this->filtre($etab, $beneficiaire, $de, $a);
        $rows = $this->db->fetchAllAssociative(
            "SELECT DATE_FORMAT(r.date_retrait, '{$fmt}') AS periode, COUNT(r.id) AS nb,
                    SUM({$this->exprKg()}) AS kg, SUM({$this->exprEconomie()}) AS economie
             FROM reservation r JOIN offre o ON o.id = r.offre_id
             WHERE {$where}
             GROUP BY periode ORDER BY periode",
            $params,
        );

        return array_map(fn (array $r) => ['periode' => $r['periode']] + $this->formater((int) $r['nb'], (float) $r['kg'], (float) $r['economie']), $rows);
    }

    /** Classement des commerçants les plus engagés. */
    public function classementCommercants(int $limite = 10): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT e.id, e.nom, COUNT(r.id) AS nb, SUM({$this->exprKg()}) AS kg
             FROM reservation r JOIN offre o ON o.id = r.offre_id JOIN etablissement e ON e.id = o.etablissement_id
             WHERE r.statut = 'RECUPEREE'
             GROUP BY e.id, e.nom ORDER BY kg DESC LIMIT ".(int) $limite,
        );

        return array_map(fn (array $r) => [
            'etablissementId' => (int) $r['id'],
            'nom' => $r['nom'],
            'nbRetraits' => (int) $r['nb'],
            'kgSauves' => round((float) $r['kg'], 2),
        ], $rows);
    }

    public function exportCsv(array $serie): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['periode', 'retraits', 'kg_sauves', 'repas_equivalents', 'co2_evite_kg', 'montant_economise'], ';');
        foreach ($serie as $l) {
            fputcsv($out, [$l['periode'], $l['nbRetraits'], $l['kgSauves'], $l['repasEquivalents'], $l['co2EviteKg'], $l['montantEconomise']], ';');
        }
        rewind($out);

        return stream_get_contents($out);
    }

    private function formater(int $nb, float $kg, float $economie): array
    {
        return [
            'nbRetraits' => $nb,
            'kgSauves' => round($kg, 2),
            'repasEquivalents' => (int) round($kg / $this->kgParRepas),
            'co2EviteKg' => round($kg * $this->co2ParKg, 2),
            'montantEconomise' => round($economie, 2),
        ];
    }

    /** Conversion en kg : KG tel quel, PORTION = 1 repas (kg_par_repas), PIECE = kg_par_piece. */
    private function exprKg(): string
    {
        return \sprintf(
            "CASE o.unite WHEN 'KG' THEN r.quantite WHEN 'PORTION' THEN r.quantite * %F ELSE r.quantite * %F END",
            $this->kgParRepas,
            $this->kgParPiece,
        );
    }

    private function exprEconomie(): string
    {
        return 'GREATEST(COALESCE(o.valeur_initiale, 0) - r.montant, 0)';
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private function filtre(?Etablissement $etab, ?User $beneficiaire, ?\DateTimeImmutable $de, ?\DateTimeImmutable $a): array
    {
        $where = ["r.statut = 'RECUPEREE'"];
        $params = [];
        if ($etab) {
            $where[] = 'o.etablissement_id = :etab';
            $params['etab'] = $etab->getId();
        }
        if ($beneficiaire) {
            $where[] = 'r.beneficiaire_id = :benef';
            $params['benef'] = $beneficiaire->getId();
        }
        if ($de) {
            $where[] = 'r.date_retrait >= :de';
            $params['de'] = $de->format('Y-m-d H:i:s');
        }
        if ($a) {
            $where[] = 'r.date_retrait <= :a';
            $params['a'] = $a->format('Y-m-d H:i:s');
        }

        return [implode(' AND ', $where), $params];
    }
}
