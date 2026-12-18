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
}