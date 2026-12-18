<?php
declare(strict_types=1);

namespace Bungalows\Model;

use Bungalows\Dates;
use PDO;

final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    public function estDisponible(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignoreReservationId = null
    ): bool {
        $sql = 'SELECT (
                    SELECT COUNT(*)
                    FROM reservation
                    WHERE id_bungalow = :id_bungalow
                      AND statut = \'CONFIRMEE\'
                      AND arrivee < :depart
                      AND depart > :arrivee
                      AND (:ignore_id IS NULL OR id != :ignore_id)
                ) + (
                    SELECT COUNT(*)
                    FROM fermeture
                    WHERE id_bungalow = :id_bungalow
                      AND debut < :depart
                      AND fin > :arrivee
                ) AS conflits';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
            ':ignore_id' => $ignoreReservationId,
        ]);

        return (int) $stmt->fetchColumn() === 0;
    }

    public function bungalowExiste(int $idBungalow): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $idBungalow]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function prochaineArriveeLibre(int $idBungalow, string $debut, int $nuits): ?string
    {
        $date = Dates::lire($debut);
        if ($date === null || $nuits < 1) {
            return null;
        }

        $limite = $date->modify('+1 year')->format('Y-m-d');
        for ($arrivee = $debut; $arrivee < $limite; $arrivee = Dates::ajouter($arrivee, 1)) {
            $depart = Dates::ajouter($arrivee, $nuits);
            if ($this->estDisponible($idBungalow, $arrivee, $depart)) {
                return $arrivee;
            }
        }

        return null;
    }
}