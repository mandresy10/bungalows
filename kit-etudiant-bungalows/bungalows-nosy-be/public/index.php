<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Model\Disponibilite;
use Bungalows\Dates;
use Bungalows\Model\Annulation;
use Bungalows\Model\ReservationDepot;
use Bungalows\Model\Saison;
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

    $erreurs = ValidationDemande::verifierDates($saisie['arrivee'], $saisie['depart'], $aujourdhui);

    $datesValides = ValidationDemande::dateValide($saisie['arrivee'])
        && ValidationDemande::dateValide($saisie['depart']);

    if ($datesValides) {
        $erreurs = array_merge($erreurs, ValidationDemande::verifierSejour(
            $saisie['arrivee'],
            $saisie['depart'],
            $saisie['adultes']
        ));

        $db = Base::ouvrir();
        $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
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

    // R7 : contrôlé seulement si la demande est valide
    if (!$erreurs) {
        $minimum = Saison::sejourMinimal($saisie['arrivee'], $saisie['depart']);
        $nuits = count(Dates::nuits($saisie['arrivee'], $saisie['depart']));
        if ($nuits < $minimum) {
            $erreurs[] = "Séjour minimal : $minimum nuits sur cette période ($nuits demandées).";
        }
    }

    page([
        'saisie' => $saisie,
        'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => !$erreurs],
        'message' => $erreurs ? null : ['type' => 'ok', 'texte' => 'Demande acceptable.'],
    ]);
});

Flight::route('POST /prochaine-arrivee', function () {
    $d = Flight::request()->data;
    $idBungalow = (int) $d->id_bungalow;
    $nuits = (int) $d->nuits;
    $debut = (string) $d->debut;
    $db = Base::ouvrir();

    if ($nuits < 1 || $nuits > 365) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Le nombre de nuits doit être compris entre 1 et 365.']]);
        return;
    }
    if (!ValidationDemande::dateValide($debut)) {
        page(['message' => ['type' => 'erreur', 'texte' => 'La date de début est invalide.']]);
        return;
    }
    $disponibilite = new Disponibilite($db);
    if (!$disponibilite->bungalowExiste($idBungalow)) {
        page(['message' => ['type' => 'erreur', 'texte' => "Ce bungalow n'existe pas."]]);
        return;
    }

    page(['recherche' => [
        'id_bungalow' => $idBungalow,
        'nuits' => $nuits,
        'debut' => $debut,
        'arrivee' => $disponibilite->prochaineArriveeLibre($idBungalow, $debut, $nuits),
    ]]);
});

Flight::route('POST /annuler/@id', function ($id) {
    $sortie = Annulation::annuler(
        new ReservationDepot(Base::ouvrir()),
        (int) $id,
        jourDuFormulaire()
    );

    if (isset($sortie['refus'])) {
        page(['message' => ['type' => 'erreur', 'texte' => $sortie['refus']]]);
        return;
    }

    $r = $sortie['resultat'];
    page(['message' => ['type' => 'ok', 'texte' =>
        "Réservation annulée. Pénalité : {$r['penalite']} Ar, "
        . "remboursement : {$r['remboursement']} Ar, reste dû : {$r['reste_du']} Ar."]]);
});

Flight::start();