<?php

namespace App\Service;

use App\Entity\Etablissement;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Statistiques FoodLoop :
 * - Impact écologique calculé uniquement sur les retraits RECUPEREE.
 * - Statistiques des offres publiées et de leurs statuts.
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
        #[Autowire('%app.kg_par_repas%')]
        private readonly float $kgParRepas,
        #[Autowire('%app.kg_par_piece%')]
        private readonly float $kgParPiece,
        #[Autowire('%app.co2_par_kg%')]
        private readonly float $co2ParKg,
    ) {
    }

    /**
     * Statistiques des offres publiées.
     * Les offres supprimées sont exclues.
     * Les dates filtrent selon la date de publication.
     */
    public function statistiquesOffres(
        ?Etablissement $etab = null,
        ?\DateTimeImmutable $de = null,
        ?\DateTimeImmutable $a = null,
    ): array {
        $where = ['o.is_deleted = 0'];
        $params = [];

        if ($etab) {
            $where[] = 'o.etablissement_id = :etab';
            $params['etab'] = $etab->getId();
        }

        if ($de) {
            $where[] = 'o.date_publication >= :de';
            $params['de'] = $de->format('Y-m-d H:i:s');
        }

        if ($a) {
            $where[] = 'o.date_publication <= :a';
            $params['a'] = $a->format('Y-m-d H:i:s');
        }

        $condition = implode(' AND ', $where);

        $row = $this->db->fetchAssociative(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN o.statut = 'DISPONIBLE' THEN 1 ELSE 0 END) AS disponibles,
                SUM(CASE WHEN o.statut = 'RESERVEE' THEN 1 ELSE 0 END) AS reservees,
                SUM(CASE WHEN o.statut = 'TERMINEE' THEN 1 ELSE 0 END) AS terminees,
                SUM(CASE WHEN o.statut = 'EXPIREE' THEN 1 ELSE 0 END) AS expirees,
                SUM(CASE WHEN o.statut = 'ANNULEE' THEN 1 ELSE 0 END) AS annulees,
                SUM(CASE WHEN o.statut = 'MASQUEE' THEN 1 ELSE 0 END) AS masquees,
                SUM(CASE WHEN o.type = 'DON' THEN 1 ELSE 0 END) AS dons,
                SUM(CASE WHEN o.type = 'VENTE' THEN 1 ELSE 0 END) AS ventes
             FROM offre o
             WHERE {$condition}",
            $params
        );

        $categories = $this->db->fetchAllAssociative(
            "SELECT o.categorie, COUNT(*) AS nombre
             FROM offre o
             WHERE {$condition}
             GROUP BY o.categorie
             ORDER BY nombre DESC",
            $params
        );

        return [
            'total' => (int) $row['total'],
            'disponibles' => (int) $row['disponibles'],
            'reservees' => (int) $row['reservees'],
            'terminees' => (int) $row['terminees'],
            'expirees' => (int) $row['expirees'],
            'annulees' => (int) $row['annulees'],
            'masquees' => (int) $row['masquees'],
            'dons' => (int) $row['dons'],
            'ventes' => (int) $row['ventes'],
            'categories' => array_map(
                static fn (array $categorie) => [
                    'categorie' => $categorie['categorie'],
                    'nombre' => (int) $categorie['nombre'],
                ],
                $categories
            ),
        ];
    }

    /**
     * Statistiques écologiques.
     * Seuls les retraits RECUPEREE sont comptabilisés.
     */
    public function resume(
        ?Etablissement $etab = null,
        ?User $beneficiaire = null,
        ?\DateTimeImmutable $de = null,
        ?\DateTimeImmutable $a = null,
    ): array {
        [$where, $params] = $this->filtre(
            $etab,
            $beneficiaire,
            $de,
            $a
        );

        $row = $this->db->fetchAssociative(
            "SELECT
                COUNT(r.id) AS nb,
                COALESCE(SUM({$this->exprKg()}), 0) AS kg,
                COALESCE(SUM({$this->exprEconomie()}), 0) AS economie
             FROM reservation r
             JOIN offre o ON o.id = r.offre_id
             WHERE {$where}",
            $params
        );

        return $this->formater(
            (int) $row['nb'],
            (float) $row['kg'],
            (float) $row['economie']
        );
    }

    /**
     * Frais de service perçus par FoodLoop.
     */
    public function fraisPlateforme(
        ?\DateTimeImmutable $de = null,
        ?\DateTimeImmutable $a = null,
    ): float {
        [$where, $params] = $this->filtre(null, null, $de, $a);

        return round(
            (float) $this->db->fetchOne(
                "SELECT COALESCE(SUM(r.frais_foodloop), 0)
                 FROM reservation r
                 WHERE {$where}",
                $params
            ),
            2
        );
    }

    /**
     * Évolution par jour, semaine, mois ou année.
     */
    public function evolution(
        string $granularite = 'mois',
        ?Etablissement $etab = null,
        ?User $beneficiaire = null,
        ?\DateTimeImmutable $de = null,
        ?\DateTimeImmutable $a = null,
    ): array {
        $fmt = self::FORMATS[$granularite]
            ?? self::FORMATS['mois'];

        [$where, $params] = $this->filtre(
            $etab,
            $beneficiaire,
            $de,
            $a
        );

        $rows = $this->db->fetchAllAssociative(
            "SELECT
                DATE_FORMAT(r.date_retrait, '{$fmt}') AS periode,
                COUNT(r.id) AS nb,
                SUM({$this->exprKg()}) AS kg,
                SUM({$this->exprEconomie()}) AS economie
             FROM reservation r
             JOIN offre o ON o.id = r.offre_id
             WHERE {$where}
             GROUP BY periode
             ORDER BY periode",
            $params
        );

        return array_map(
            fn (array $r) => [
                'periode' => $r['periode'],
            ] + $this->formater(
                (int) $r['nb'],
                (float) $r['kg'],
                (float) $r['economie']
            ),
            $rows
        );
    }

    /**
     * Classement des commerçants les plus engagés.
     */
    public function classementCommercants(int $limite = 10): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT
                e.id,
                e.nom,
                COUNT(r.id) AS nb,
                SUM({$this->exprKg()}) AS kg
             FROM reservation r
             JOIN offre o ON o.id = r.offre_id
             JOIN etablissement e ON e.id = o.etablissement_id
             WHERE r.statut = 'RECUPEREE'
             GROUP BY e.id, e.nom
             ORDER BY kg DESC
             LIMIT ".(int) $limite
        );

        return array_map(
            static fn (array $r) => [
                'etablissementId' => (int) $r['id'],
                'nom' => $r['nom'],
                'nbRetraits' => (int) $r['nb'],
                'kgSauves' => round((float) $r['kg'], 2),
            ],
            $rows
        );
    }

    /**
     * Export CSV.
     */
    public function exportCsv(array $serie): string
    {
        $out = fopen('php://temp', 'r+');

        fputcsv(
            $out,
            [
                'periode',
                'retraits',
                'kg_sauves',
                'repas_equivalents',
                'co2_evite_kg',
                'montant_economise',
            ],
            ';'
        );

        foreach ($serie as $l) {
            fputcsv(
                $out,
                [
                    $l['periode'],
                    $l['nbRetraits'],
                    $l['kgSauves'],
                    $l['repasEquivalents'],
                    $l['co2EviteKg'],
                    $l['montantEconomise'],
                ],
                ';'
            );
        }

        rewind($out);

        return stream_get_contents($out);
    }

    /**
     * Formater les indicateurs écologiques.
     */
    private function formater(
        int $nb,
        float $kg,
        float $economie,
    ): array {
        return [
            'nbRetraits' => $nb,
            'kgSauves' => round($kg, 2),
            'repasEquivalents' => (int) round(
                $kg / $this->kgParRepas
            ),
            'co2EviteKg' => round(
                $kg * $this->co2ParKg,
                2
            ),
            'montantEconomise' => round($economie, 2),
        ];
    }

    /**
     * Conversion des quantités en kilogrammes.
     */
    private function exprKg(): string
    {
        return \sprintf(
            "CASE o.unite
                WHEN 'KG' THEN r.quantite
                WHEN 'PORTION' THEN r.quantite * %F
                ELSE r.quantite * %F
             END",
            $this->kgParRepas,
            $this->kgParPiece
        );
    }

    /**
     * Calcul de l'économie réalisée.
     */
    private function exprEconomie(): string
    {
        return 'GREATEST(
            COALESCE(o.valeur_initiale, 0) - r.montant,
            0
        )';
    }

    /**
     * Filtrage des retraits validés.
     */
    private function filtre(
        ?Etablissement $etab,
        ?User $beneficiaire,
        ?\DateTimeImmutable $de,
        ?\DateTimeImmutable $a,
    ): array {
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

        return [
            implode(' AND ', $where),
            $params,
        ];
    }
}
