<?php
declare(strict_types=1);

namespace Bungalows\Model;

use Bungalows\Dates;
use PDO;

final class Tarification
{
    public function __construct(private PDO $db)
    {
    }

    public function compterSejoursTermines(string $email, string $jour): int
    {
        $emailNormalise = mb_strtolower(trim($email));
        if ($emailNormalise === '') {
            return 0;
        }

        $sql = 'SELECT COUNT(*)
                FROM reservation
                WHERE LOWER(TRIM(email)) = :email
                  AND statut = \'CONFIRMEE\'
                  AND depart <= :jour';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':email' => $emailNormalise,
            ':jour' => $jour,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function remiseLongueDureePct(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        if ($nbNuits >= 7) {
            return 10;
        }
        return 0;
    }

    public function remiseFidelitePct(string $email, string $jour, bool $contientHauteSaison): int
    {
        if ($contientHauteSaison) {
            return 0;
        }

        $sejours = $this->compterSejoursTermines($email, $jour);
        if ($sejours >= 5) {
            return 8;
        }
        if ($sejours >= 2) {
            return 5;
        }
        return 0;
    }

    /** @return array{type: string, pct: int, montant: int} */
    public function calculerRemise(
        int $sousTotal,
        int $nbNuits,
        string $email,
        string $jour,
        bool $contientHauteSaison
    ): array {
        $pctDuree = $this->remiseLongueDureePct($nbNuits);
        $pctFidelite = $this->remiseFidelitePct($email, $jour, $contientHauteSaison);

        if ($pctDuree === 0 && $pctFidelite === 0) {
            return ['type' => 'aucune', 'pct' => 0, 'montant' => 0];
        }

        if ($pctDuree >= $pctFidelite) {
            $pct = $pctDuree;
            $type = 'longue_duree';
        } else {
            $pct = $pctFidelite;
            $type = 'fidelite';
        }

        $montant = intdiv($sousTotal * $pct + 50, 100);

        return ['type' => $type, 'pct' => $pct, 'montant' => $montant];
    }

    public function calculerTaxe(int $adultes, int $nbNuits): int
    {
        $nuitsTaxables = min(max(0, $nbNuits), 7);
        return max(0, $adultes) * 2000 * $nuitsTaxables;
    }

public function calculerAcompte(int $net, string $jour, string $arrivee): int
{
    if ($net <= 0) {
        return 0;
    }
    if (Dates::ecartJours($jour, $arrivee) < 7) {
        return $net;
    }

    // 30 % du net, puis arrondi au millier supérieur.
    $arrondiMillier = intdiv($net * 30 + 99999, 100000) * 1000;
    return min($net, $arrondiMillier);
}

    /** @return array{sous_total: int, remise_type: string, remise_pct: int, remise: int, net: int, taxe: int, total: int, acompte: int} */
    public function calculerDevis(
        int $sousTotal,
        int $nbNuits,
        int $adultes,
        string $email,
        string $jour,
        string $arrivee,
        bool $contientHauteSaison
    ): array {
        $remise = $this->calculerRemise($sousTotal, $nbNuits, $email, $jour, $contientHauteSaison);
        $net = $sousTotal - $remise['montant'];
        $taxe = $this->calculerTaxe($adultes, $nbNuits);
        $total = $net + $taxe;
        $acompte = $this->calculerAcompte($net, $jour, $arrivee);

        return [
            'sous_total' => $sousTotal,
            'remise_type' => $remise['type'],
            'remise_pct' => $remise['pct'],
            'remise' => $remise['montant'],
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }
}