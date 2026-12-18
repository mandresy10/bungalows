<?php
namespace Bungalows\Model;

class Saison
{
    // Renvoie 150 (haute), 120 (moyenne) ou 100 (basse) pour la nuit donnée (AAAA-MM-JJ)
    public static function coefficient(string $nuit): int
    {
        $moisJour = substr($nuit, 5); // "MM-JJ" : se compare bien comme du texte

        // Haute : 15 juillet au 15 septembre, et 15 décembre au 5 janvier
        if (($moisJour >= '07-15' && $moisJour <= '09-15') || $moisJour >= '12-15' || $moisJour <= '01-05') {
            return 150;
        }
        // Moyenne : 1er mai au 14 juillet, et 16 septembre au 30 novembre
        if (($moisJour >= '05-01' && $moisJour <= '07-14') || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
            return 120;
        }
        // Basse : le reste
        return 100;
    }

    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === 150;
    }
}