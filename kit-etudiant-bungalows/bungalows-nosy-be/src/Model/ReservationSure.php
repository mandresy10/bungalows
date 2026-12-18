<?php
declare(strict_types=1);

namespace Bungalows\Model;

use PDO;
use Throwable;

final class ReservationSure
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{ok: bool, erreurs: array, id?: int, message: string} */
    public function reserver(array $saisie, string $jour): array
    {
        try {
            $this->db->exec('BEGIN IMMEDIATE');

            $verification = (new DemandeSejour($this->db))->verifier($saisie, $jour);

            if ($verification['erreurs'] !== []) {
                $this->db->exec('COMMIT');
                return [
                    'ok' => false,
                    'erreurs' => $verification['erreurs'],
                    'message' => 'Réservation refusée.',
                ];
            }

            $stmt = $this->db->prepare('INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
                VALUES (?, ?, ?, ?, ?, ?, ?, \'CONFIRMEE\', ?, ?, ?, ?)');

            $stmt->execute([
                $saisie['id_bungalow'],
                $saisie['nom_client'],
                $saisie['email'],
                $saisie['arrivee'],
                $saisie['depart'],
                $saisie['adultes'],
                $saisie['enfants'],
                $verification['devis']['net'],
                $verification['devis']['taxe'],
                $verification['devis']['acompte'],
                $jour,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->exec('COMMIT');

            return [
                'ok' => true,
                'erreurs' => [],
                'id' => $id,
                'message' => 'Réservation confirmée.',
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->exec('ROLLBACK');
            }

            return [
                'ok' => false,
                'erreurs' => ['Réservation impossible : ' . $e->getMessage()],
                'message' => 'Réservation impossible.',
            ];
        }
    }
}
