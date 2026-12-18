<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Model\DemandeSejour;
use Bungalows\Model\ReservationSure;

function supprimerTests(PDO $db, string $email): void
{
    $stmt = $db->prepare('DELETE FROM reservation WHERE email = :email');
    $stmt->execute([':email' => $email]);
}

function inserer(PDO $db, array $saisie, array $verification, string $jour): int
{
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
        $jour,
    ]);

    return (int) $db->lastInsertId();
}

$jour = '2026-12-18';
$emailSansVerrou = 'sans-verrou@exemple.mg';
$emailAvecVerrou = 'avec-verrou@exemple.mg';

$saisieSansVerrou = [
    'id_bungalow' => 1,
    'nom_client' => 'Test sans verrou',
    'email' => $emailSansVerrou,
    'arrivee' => '2029-06-10',
    'depart' => '2029-06-12',
    'adultes' => 2,
    'enfants' => 0,
];

$dbA = Base::ouvrir();
$dbB = Base::ouvrir();
supprimerTests($dbA, $emailSansVerrou);

echo "A. Vérification suivie d'une insertion sans verrou\n";
$verificationA = (new DemandeSejour($dbA))->verifier($saisieSansVerrou, $jour);
$verificationB = (new DemandeSejour($dbB))->verifier($saisieSansVerrou, $jour);

$idA = inserer($dbA, $saisieSansVerrou, $verificationA, $jour);
$idB = inserer($dbB, $saisieSansVerrou, $verificationB, $jour);

echo "Deux insertions acceptées : $idA et $idB.\n";

$stmt = $dbA->prepare('SELECT COUNT(*) FROM reservation
    WHERE id_bungalow = 1 AND statut = \'CONFIRMEE\'
      AND arrivee < :depart AND depart > :arrivee');
$stmt->execute([
    ':depart' => $saisieSansVerrou['depart'],
    ':arrivee' => $saisieSansVerrou['arrivee'],
]);
echo 'Chevauchements présents : ' . $stmt->fetchColumn() . "\n\n";

supprimerTests($dbA, $emailSansVerrou);
$stmt = null;
$dbA = null;
$dbB = null;

$saisieAvecVerrou = [
    'id_bungalow' => 1,
    'nom_client' => 'Test avec verrou',
    'email' => $emailAvecVerrou,
    'arrivee' => '2029-07-10',
    'depart' => '2029-07-12',
    'adultes' => 2,
    'enfants' => 0,
];

$db1 = Base::ouvrir();
$db2 = Base::ouvrir();
$db2->setAttribute(PDO::ATTR_TIMEOUT, 1);
supprimerTests($db1, $emailAvecVerrou);

echo "B. Insertion protégée avec BEGIN IMMEDIATE\n";
$db1->exec('BEGIN IMMEDIATE');
$verification1 = (new DemandeSejour($db1))->verifier($saisieAvecVerrou, $jour);

if ($verification1['erreurs'] !== []) {
    echo 'Première demande refusée : ' . implode('; ', $verification1['erreurs']) . "\n";
    $db1->exec('ROLLBACK');
} else {
    $id1 = inserer($db1, $saisieAvecVerrou, $verification1, $jour);
    echo "Première transaction : réservation $id1 insérée, COMMIT non effectué.\n";

    $resultat2 = (new ReservationSure($db2))->reserver($saisieAvecVerrou, $jour);
    echo 'Deuxième demande pendant le verrou : ';
    echo $resultat2['ok'] ? "acceptée (anomalie)\n" : implode('; ', $resultat2['erreurs']) . "\n";

    $db1->exec('COMMIT');
    echo "Première transaction : COMMIT effectué.\n";

    $verification2 = (new DemandeSejour($db2))->verifier($saisieAvecVerrou, $jour);
    echo 'Après COMMIT : ';
    echo $verification2['erreurs'] === []
        ? "accès obtenu (anomalie)\n"
        : implode('; ', $verification2['erreurs']) . "\n";
}

supprimerTests($db1, $emailAvecVerrou);
