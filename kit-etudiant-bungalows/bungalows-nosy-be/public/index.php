<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Model\Disponibilite;
use Bungalows\Model\Saison;
use Bungalows\Model\Tarif;
use Bungalows\Model\Tarification;
use Bungalows\Model\ValidationDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $saisie = demande();
    $aujourdhui = jourDuFormulaire();
    $db = Base::ouvrir();

    $erreurs = ValidationDemande::verifierDates($saisie['arrivee'], $saisie['depart'], $aujourdhui);

    $datesValides = ValidationDemande::dateValide($saisie['arrivee'])
        && ValidationDemande::dateValide($saisie['depart']);

    $bungalow = null;

    if ($datesValides) {
        $erreurs = array_merge($erreurs, ValidationDemande::verifierSejour(
            $saisie['arrivee'],
            $saisie['depart'],
            $saisie['adultes']
        ));

        $requete = $db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = ?');
        $requete->execute([$saisie['id_bungalow']]);
        $bungalow = $requete->fetch();

        if (!$bungalow) {
            $erreurs[] = "Ce bungalow n'existe pas.";
        } else {
            $erreurs = array_merge($erreurs, ValidationDemande::verifierCapacite(
                $saisie['adultes'],
                $saisie['enfants'],
                (int) $bungalow['capacite']
            ));
        }

        if ($erreurs === []) {
            $dispo = new Disponibilite($db);
            if (!$dispo->estDisponible($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
                $erreurs[] = "Le bungalow n'est pas disponible sur cette période.";
            }
        }
    }

    if (!$erreurs) {
        $minimum = Saison::sejourMinimal($saisie['arrivee'], $saisie['depart']);
        $nuitsListe = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $nuits = count($nuitsListe);
        if ($nuits < $minimum) {
            $erreurs[] = "Séjour minimal : $minimum nuits sur cette période ($nuits demandées).";
        }
    }

    $lignes = [];
    $detail = [];

    if (!$erreurs && $bungalow !== null) {
        $nuitsListe = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $nbNuits = count($nuitsListe);
        $contientHauteSaison = false;
        foreach ($nuitsListe as $nuit) {
            if (Saison::estHaute($nuit)) {
                $contientHauteSaison = true;
                break;
            }
        }

        $detail = Tarif::detail((int) $bungalow['prix_base'], $saisie['arrivee'], $saisie['depart']);
        $sousTotal = Tarif::sousTotal($detail);

        $tarification = new Tarification($db);
        $devis = $tarification->calculerDevis(
            $sousTotal,
            $nbNuits,
            $saisie['adultes'],
            $saisie['email'],
            $aujourdhui,
            $saisie['arrivee'],
            $contientHauteSaison
        );

        $lignes = [
            ['Bungalow', (string) $bungalow['nom']],
            ['Nuits', (string) $nbNuits],
            ['Sous-total', number_format($devis['sous_total'], 0, ',', ' ') . ' Ar'],
            ['Remise (' . $devis['remise_type'] . ' ' . $devis['remise_pct'] . '%)', '-' . number_format($devis['remise'], 0, ',', ' ') . ' Ar'],
            ['Net hébergement', number_format($devis['net'], 0, ',', ' ') . ' Ar'],
            ['Taxe de séjour', number_format($devis['taxe'], 0, ',', ' ') . ' Ar'],
            ['Total estimé', number_format($devis['total'], 0, ',', ' ') . ' Ar'],
            ['Acompte demandé', number_format($devis['acompte'], 0, ',', ' ') . ' Ar'],
        ];
    }

    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => !$erreurs,
        ],
        'message' => $erreurs ? null : ['type' => 'ok', 'texte' => 'Devis calculé.'],
    ]);
});

Flight::start();