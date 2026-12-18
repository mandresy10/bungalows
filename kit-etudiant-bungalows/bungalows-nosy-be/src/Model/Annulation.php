<?php
declare(strict_types=1);

namespace Bungalows\Model;

use Bungalows\Dates;

final class Annulation
{
    public static function pourcentagePenalite(string $jourAnnulation, string $arrivee): int
    {
        $jours = Dates::ecartJours($jourAnnulation, $arrivee);
        $hauteSaison = Saison::estHaute($arrivee);

        if ($hauteSaison) {
            if ($jours >= 28) {
                return 0;
            }
            if ($jours >= 14) {
                return 30;
            }
            if ($jours >= 4) {
                return 70;
            }
            return 100;
        }

        if ($jours >= 14) {
            return 0;
        }
        if ($jours >= 7) {
            return 30;
        }
        if ($jours >= 2) {
            return 70;
        }
        return 100;
    }

    public static function calculer(int $net, int $verse, string $jourAnnulation, string $arrivee): array
    {
        $pourcentage = self::pourcentagePenalite($jourAnnulation, $arrivee);
        $penalite = intdiv($net * $pourcentage + 50, 100);

        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }
}
