<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Model\DemandeSejour;
use Bungalows\Model\Disponibilite;
use Bungalows\Model\Annulation;
use Bungalows\Model\ReservationDepot;
use Bungalows\Model\Saison;
use Bungalows\Model\Tarif;
use Bungalows\Model\Tarification;
use Bungalows\Model\ValidationDemande;
use Bungalows\Model\ReservationSure;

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
    $verification = (new DemandeSejour(Base::ouvrir()))->verifier($saisie, $aujourdhui);

    $erreurs = $verification['erreurs'];
    $detail = $verification['detail'];
    $lignes = [];

    if ($erreurs === [] && $verification['bungalow'] !== null && $verification['devis'] !== null) {
        $bungalow = $verification['bungalow'];
        $devis = $verification['devis'];

        $lignes = [
            ['Bungalow', (string) $bungalow['nom']],
            ['Nuits', (string) $verification['nuits']],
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
            'reservable' => $erreurs === [],
        ],
        'message' => $erreurs ? null : ['type' => 'ok', 'texte' => 'Devis calculé.'],
    ]);
});

Flight::route('POST /reserver', function () {
    $saisie = demande();
    $aujourdhui = jourDuFormulaire();
    $resultat = (new ReservationSure(Base::ouvrir()))->reserver($saisie, $aujourdhui);

    if ($resultat['ok']) {
        page([
            'saisie' => $saisie,
            'message' => [
                'type' => 'ok',
                'texte' => $resultat['message'] . ' Numéro ' . $resultat['id'] . '.',
            ],
        ]);
        return;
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
        'resultat' => [
            'erreurs' => $resultat['erreurs'],
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => null,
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