# Journal de bord individuel

**Nom et prénom :** ANDRIAMAHENINTSOA Mandresy Franckenstein
**Numéro étudiant :** ETU3880
**Binôme avec :** RALIJAONA Jonathan Andriamanamisaina (ETU4102)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h44 | 1 | Controle de disponibilite (R2) | `bc0036d` | 7 essais R2 (Ylang/Vanille/fermetures) : OK | Branche `devB`, push upstream a lancer |
| 2 | 18/12 14h24 | 2 | Calcul remises, taxe et acompte (R8-R12) | `88d553b` | Exemples C, D, E, G : OK | En attente du prix par nuit de Personne A pour POST /devis |
| 3 | 18/12 16h03 | 3 | Ajout du calcul de penalite d'annulation | `d47ae8b` | Penalites Rakoto : 0 %, 30 %, 70 % ; haute saison : 0 %, 70 %, 70 %, 100 % | Arrondis entiers verifies : remboursements et restes dus conformes aux jeux d’essai |
| 4 | 18/12 17h10 | 3 | Centralisation des contrôles R1–R4, R7 et du devis | `983fffb` | Date invalide, départ égal, capacité, séjour minimal et devis A : OK | Logique réutilisable pour la réservation |
| 5 | 18/12 16h30 | 3 | Ajout de la route protégée `/reserver` | `37b82a4` | Première réservation acceptée ; seconde réservation identique refusée | Transaction `BEGIN IMMEDIATE`, COMMIT ou ROLLBACK validés par les tests HTTP |
| 6 | 18/12 17h55 | 3 | Ajout de `ReservationSure` et preuve de concurrence | `c66d06c` | Sans verrou : 2 insertions acceptées ; avec `BEGIN IMMEDIATE` : seconde demande refusée | Base réelle préservée ; tests sur base temporaire : 1 seule réservation acceptée |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | 23de39a | POST /devis doit appeler Disponibilite::estDisponible() uniquement quand $erreurs === []| 4d85ca4 |
| 2 | c8133ca | `Saison` et `Tarif` couvrent bien R5–R7 ; verifier `prix_base` et le formatage des lignes dans `accueil.php` | Branche dans `POST /devis` apres `88d553b` |
| 3 | c66d06c | Vérifier que la disponibilité, l’insertion et le ROLLBACK restent dans la transaction protégée | OK — réservation sûre testée sur base temporaire |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | c82b55e |
| 2 | `niveau-2` | 020bda2 |
| 3 | `niveau-3` | |
