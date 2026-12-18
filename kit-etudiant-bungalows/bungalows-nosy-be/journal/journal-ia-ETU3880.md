# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIAMAHENINTSOA Mandresy Franckenstein
**Numéro étudiant :** ETU3880
**Binôme avec :** RALIJAONA Jonathan Andriamanamisaina (ETU4102)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 12h44 | Gemini | Verification et correction de la requete, creation de la fonction | Gardee | Integration dans `src/Model/Disponibilite.php` | 7 essais CLI R2 : OK | `bc0036d` |
| 2 | 14h40 | Gemini | Creation des fonctions `compterSejoursTermines()`, `calculerAcompte()`, `calculerRemise()`; et correction de la fonction `calculerTaxe()` | Gardee | Integration dans `src/Model/Tarification.php` | Coherence R8-R12 et arrondis entiers verifiee | `88d553b` |
| 3 | 15h56 | Gemini | Correction d'un  bug dans la fonction `calculerAcompte()` | Gardee | Correction dans `src/Model/Tarification.php` | verification reussie | `c5bf915` |
| 4 | 16h11 | Gemini | Creation de la fonction `PourcentagePenalite()` | Gardee | integration dans `src/Model/Annulation.php` | execution `php -r` sans erreur | `d47ae8b` |
| 5 | 18/12 16h45 | Gemini | Centraliser les contrôles R1–R4, R7 et le calcul du devis avant réservation | Gardée avec modification | Creation de `src/Model/DemandeSejour.php` et simplification de `/devis` | Date invalide, départ égal, capacité et séjour minimal testés ; devis A conforme | `983fffb` |
| 6 | 18/12 17h25 | Gemini | Ajouter la route protégée `/reserver` | Gardée | Ajout de `BEGIN IMMEDIATE`, vérification complète, insertion et fermeture des transactions | Première réservation acceptée ; seconde réservation identique refusée | `37b82a4` |
| 7 | 18/12 17h55 | GitHub Copilot | Finaliser la réservation sûre et démontrer la concurrence | Gardée | Extraction dans `src/Model/ReservationSure.php`, simplification de `/reserver` et écriture de `concurrence.php` | Test temporaire réussi ; aucune donnée ajoutée à la base réelle ; seconde réservation refusée | `c66d06c` |

## Bilan personnel (trois à cinq lignes)

1. L’IA n’a pas suffi seule : j’ai repéré qu’il fallait créer une base temporaire pour les tests afin de ne pas polluer les données réelles.
2. J’ai compris que `BEGIN IMMEDIATE` verrouille SQLite avant la vérification et protège donc l’intervalle entre disponibilité et insertion.
3. Je sais expliquer R15 : disponibilité et insertion doivent rester dans la même transaction pour empêcher les doubles réservations.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA ayant influencé mon niveau 3 y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
