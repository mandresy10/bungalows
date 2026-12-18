<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Model\Saison;
use Bungalows\Model\ValidationDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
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

/** Lit les champs du formulaire de demande de séjour. */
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

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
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
        // R4
        $erreurs = array_merge($erreurs, ValidationDemande::verifierSejour(
            $saisie['arrivee'],
            $saisie['depart'],
            $saisie['adultes']
        ));

        // R3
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

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
