<?php
namespace Bungalows\Model;

use Bungalows\Dates;

class Annulation
{
    // Pourcentage de pénalité selon le nombre de jours avant l'arrivée.
    // $facteur = 1 en temps normal (R14 le passera à 2 en haute saison).
    public static function pourcentagePenalite(int $joursAvant, int $facteur = 1): int
    {
        if ($joursAvant >= 14 * $facteur) {
            return 0;
        }
        if ($joursAvant >= 7 * $facteur) {
            return 30;
        }
        if ($joursAvant >= 2 * $facteur) {
            return 70;
        }
        return 100; // 0 ou 1 jour, ou arrivée dépassée (jours négatifs)
    }

    // Renvoie pénalité, remboursement et reste dû (entiers, en ariary)
    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation, int $facteur = 1): array
    {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $pourcentage = self::pourcentagePenalite($joursAvant, $facteur);

        $penalite = intdiv($net * $pourcentage + 50, 100); // arrondi 0,5 vers le haut

        return [
            'jours_avant' => $joursAvant,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

        // R14 : 2 si la nuit d'arrivée est de haute saison (seuils doublés), sinon 1
    public static function facteur(string $arrivee): int
    {
        return Saison::estHaute($arrivee) ? 2 : 1;
    }

        // Annule une réservation. Renvoie ['refus' => texte] ou ['resultat' => [...]]
    public static function annuler(ReservationDepot $depot, int $id, string $dateAnnulation): array
    {
        $reservation = $depot->trouver($id);

        if (!$reservation) {
            return ['refus' => 'Réservation inconnue.'];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['refus' => 'Cette réservation est déjà annulée.'];
        }
        if ($dateAnnulation >= $reservation['depart']) {
            return ['refus' => 'Séjour terminé : annulation impossible.'];
        }

        $resultat = self::calculer(
            (int) $reservation['net'],
            (int) $reservation['verse'],
            $reservation['arrivee'],
            $dateAnnulation,
            self::facteur($reservation['arrivee']) // R14
        );

        $depot->marquerAnnulee($id, $resultat, $dateAnnulation);
        return ['resultat' => $resultat];
    }
}