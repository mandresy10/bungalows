<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Model\DemandeSejour;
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
    $db = Base::ouvrir();

    try {
        $db->exec('BEGIN IMMEDIATE');

        $verification = (new DemandeSejour($db))->verifier($saisie, $aujourdhui);

        if ($verification['erreurs'] === []) {
            $stmt = $db->prepare('INSERT INTO reservation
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
                $aujourdhui,
            ]);

            $idReservation = (int) $db->lastInsertId();
            $db->exec('COMMIT');

            page([
                'saisie' => $saisie,
                'message' => [
                    'type' => 'ok',
                    'texte' => 'Réservation confirmée sous le numéro ' . $idReservation . '.',
                ],
            ]);
            return;
        }

        $db->exec('COMMIT');
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $verification['erreurs'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => null,
        ]);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->exec('ROLLBACK');
        }

        page([
            'saisie' => $saisie,
            'message' => [
                'type' => 'erreur',
                'texte' => 'Réservation impossible : ' . $e->getMessage(),
            ],
        ]);
    }
});

Flight::start();