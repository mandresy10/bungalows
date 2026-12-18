<?php
namespace Bungalows\Model;

class ValidationDemande
{
    // Vrai seulement si le texte est une vraie date au format AAAA-MM-JJ
    public static function dateValide(string $texte): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $texte);
        return $date !== false && $date->format('Y-m-d') === $texte;
    }

    // R1 : renvoie la liste des refus (tableau vide = tout est bon)
    public static function verifierDates(string $arrivee, string $depart, string $aujourdhui): array
    {
        $erreurs = [];

        if (!self::dateValide($arrivee)) {
            $erreurs[] = "La date d'arrivée est invalide.";
        }
        if (!self::dateValide($depart)) {
            $erreurs[] = "La date de départ est invalide.";
        }
        if ($erreurs) {
            return $erreurs; // date invalide : seul ce refus s'affiche
        }

        if ($arrivee < $aujourdhui) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }
        return $erreurs;
    }

        // R3 : renvoie la liste des refus de capacité
    public static function verifierCapacite(int $adultes, int $enfants, int $capacite): array
    {
        $places = $adultes + intdiv($enfants + 1, 2); // 2 enfants = 1 place, arrondi au supérieur
        if ($places > $capacite) {
            return ["Capacité dépassée : $places places nécessaires pour $capacite."];
        }
        return [];
    }

        // R4 : durée (30 nuits max) et au moins un adulte
    // À appeler seulement si les deux dates sont valides
    public static function verifierSejour(string $arrivee, string $depart, int $adultes): array
    {
        $erreurs = [];

        $nuits = (new \DateTime($arrivee))->diff(new \DateTime($depart))->days;
        if ($depart > $arrivee && $nuits > 30) {
            $erreurs[] = "Un séjour dure 30 nuits au plus ($nuits demandées).";
        }
        if ($adultes < 1) {
            $erreurs[] = "Il faut au moins un adulte.";
        }
        return $erreurs;
    }
}