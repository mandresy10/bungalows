<?php
namespace Bungalows\Model;

use PDO;

class ReservationDepot
{
    public function __construct(private PDO $db)
    {
    }

    public function trouver(int $id): ?array
    {
        $requete = $this->db->prepare('SELECT * FROM reservation WHERE id = ?');
        $requete->execute([$id]);
        return $requete->fetch() ?: null;
    }

    public function marquerAnnulee(int $id, array $resultat, string $dateAnnulation): void
    {
        $requete = $this->db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
             WHERE id = ?"
        );
        $requete->execute([$resultat['penalite'], $resultat['remboursement'], $dateAnnulation, $id]);
    }
}