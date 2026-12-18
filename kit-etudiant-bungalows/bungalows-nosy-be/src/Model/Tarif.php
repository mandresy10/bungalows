<?php
namespace Bungalows\Model;

use Bungalows\Dates;

class Tarif
{
    // Prix d'une nuit = base × saison% × week-end% / 10 000, arrondi à l'ariary (0,5 vers le haut)
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $jour = (int) (new \DateTime($nuit))->format('N'); // 5 = vendredi, 6 = samedi
        $weekend = ($jour === 5 || $jour === 6) ? 120 : 100;
        $saison = Saison::coefficient($nuit);

        return intdiv($prixBase * $saison * $weekend + 5000, 10000);
    }

    // Détail nuit par nuit : [[nuit, prix], ...] (format attendu par la page)
    public static function detail(int $prixBase, string $arrivee, string $depart): array
    {
        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }

    // Sous-total = somme des prix des nuits
    public static function sousTotal(array $detail): int
    {
        return array_sum(array_column($detail, 1));
    }
}