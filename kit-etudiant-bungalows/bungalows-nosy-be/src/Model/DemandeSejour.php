<?php
declare(strict_types=1);

namespace Bungalows\Model;

use Bungalows\Dates;
use PDO;

final class DemandeSejour
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{erreurs: array, bungalow: array|null, detail: array, devis: array|null, nuits: int} */
    public function verifier(array $saisie, string $jour, ?int $ignoreReservationId = null): array
    {
        $erreurs = ValidationDemande::verifierDates(
            $saisie['arrivee'],
            $saisie['depart'],
            $jour
        );

        $datesValides = ValidationDemande::dateValide($saisie['arrivee'])
            && ValidationDemande::dateValide($saisie['depart']);
        $bungalow = null;

        if ($datesValides) {
            $erreurs = array_merge($erreurs, ValidationDemande::verifierSejour(
                $saisie['arrivee'],
                $saisie['depart'],
                $saisie['adultes']
            ))
            ;

            $requete = $this->db->prepare(
                'SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = ?'
            );
            $requete->execute([$saisie['id_bungalow']]);
            $bungalow = $requete->fetch();

            if (!$bungalow) {
                $erreurs[] = "Ce bungalow n'existe pas.";
            } else {
                $erreurs = array_merge($erreurs, ValidationDemande::verifierCapacite(
                    $saisie['adultes'],
                    $saisie['enfants'],
                    (int) $bungalow['capacite']
                ))
                ;
            }

            if ($erreurs === [] && $bungalow !== null) {
                $disponibilite = new Disponibilite($this->db);
                if (!$disponibilite->estDisponible(
                    $saisie['id_bungalow'],
                    $saisie['arrivee'],
                    $saisie['depart'],
                    $ignoreReservationId
                )) {
                    $erreurs[] = "Le bungalow n'est pas disponible sur cette période.";
                }
            }

            if ($erreurs === []) {
                $minimum = Saison::sejourMinimal($saisie['arrivee'], $saisie['depart']);
                $nuitsListe = Dates::nuits($saisie['arrivee'], $saisie['depart']);
                $nuits = count($nuitsListe);
                if ($nuits < $minimum) {
                    $erreurs[] = "Séjour minimal : $minimum nuits sur cette période ($nuits demandées).";
                }
            }
        }

        $detail = [];
        $devis = null;
        $nuits = 0;

        if ($erreurs === [] && $bungalow !== null) {
            $nuitsListe = Dates::nuits($saisie['arrivee'], $saisie['depart']);
            $nuits = count($nuitsListe);
            $contientHauteSaison = false;

            foreach ($nuitsListe as $nuit) {
                if (Saison::estHaute($nuit)) {
                    $contientHauteSaison = true;
                    break;
                }
            }

            $detail = Tarif::detail(
                (int) $bungalow['prix_base'],
                $saisie['arrivee'],
                $saisie['depart']
            );
            $sousTotal = Tarif::sousTotal($detail);

            $devis = (new Tarification($this->db))->calculerDevis(
                $sousTotal,
                $nuits,
                $saisie['adultes'],
                $saisie['email'],
                $jour,
                $saisie['arrivee'],
                $contientHauteSaison
            );
        }

        return [
            'erreurs' => $erreurs,
            'bungalow' => $bungalow,
            'detail' => $detail,
            'devis' => $devis,
            'nuits' => $nuits,
        ];
    }
}
