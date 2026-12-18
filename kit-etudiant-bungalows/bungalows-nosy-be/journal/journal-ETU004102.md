# Journal de bord individuel

**Nom et prénom :** RALIJAONA Jonathan Andriamanamisaina
**Numéro étudiant :** ETU4102
**Binôme avec :** ANDRIAMAHENINTSOA Mandresy Franckenstein (ETU3880)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h45 | 1 | Validation des dates (R1) | `23de39a` | Date invalide : refus seul ; départ avant ou égal à l'arrivée : refus ; arrivée dans le passé : refus | Bogue : `date('YYYY-MM-JJ')` n'est pas un format PHP valide, corrigé en `date('Y-m-d')` |
| 2 | 18/12 13h11 | 1 | Validation de la capacité (R3) | `634d3cd` | Ylang 2 adultes + 1 enfant : refus, 3 places nécessaires pour 2 | Arrondi supérieur des enfants avec `intdiv($enfants + 1, 2)` |
| 3 | 18/12 13h30 | 1 | Validation du séjour (R4) | `987f65e` | Séjour de 35 nuits : refus, 30 nuits au plus ; 0 adulte : refus, au moins un adulte | |
| 4 | 18/12 13h49 | 2 | Saisons (R5) | `a549eda` | 12 bornes conformes : 30 avr 100, 1er mai 120, 14 juil 120, 15 juil 150, 15 sept 150, 16 sept 120, 30 nov 120, 1er déc 100, 14 déc 100, 15 déc 150, 5 janv 150, 6 janv 100 | Saison calculée sur MM-JJ, sans l'année |
| 5 | 18/12 14h47 | 2 | Majoration week-end et prix d'une nuit (R6) | `c8c0a19` | Vanille 4 → 7 février 2027 : sous-total 612 000 Ar | Arrondi en entiers, sans `float` |
| 6 | 18/12 15h00 | 2 | Séjour minimal (R7) | `c8133ca` | 24 → 27 déc 2027 : refus, 5 nuits minimum (3 demandées) | Le navigateur disait « acceptable » : j'avais saisi janvier au lieu de décembre |
| 7 | 18/12 15h30 | 3 | Pénalité d'annulation (R13) | `e01bb26` | Rakoto, 14 jours avant : pénalité 0, remboursement 137 000 | |
| 8 | 18/12 16h00 | 3 | Seuils doublés en haute saison (R14) | `d1e75fd` | 7 août 2027, 3 jours avant : facteur 1 donne 70 %, facteur 2 donne 100 % | |
| 9 | 18/12  16h20| 3 | Route `POST /annuler/@id` et suppression logique | d1e75fd | Réservation annulée. Pénalité : 0 Ar, remboursement : 500000 Ar, reste dû : 0 Ar. | Bogue : route déclarée à l'intérieur de `/devis`, donc 404 ; sortie de `/devis` mais deja corrigée |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `bc0036d` | La condition de chevauchement de `Disponibilite` (`arrivee < :depart AND depart > :arrivee`) utilise des bornes strictes : une arrivée le jour d'un départ est acceptée. | Aucun changement nécessaire |
| 2 | `88d553b` | Dans `calculerAcompte()`, la ligne `intdiv($net * 30 + 999, 1000) * 1000` calcule en réalité 3 % du net et non 30 %. Pour 30 % arrondi au millier supérieur, il faut écrire `intdiv($net * 30 + 99999, 100000) * 1000`. Avec le net de l'exemple A (612 000 Ar), la version actuelle donne le net entier à cause du `min()`, alors que le résultat attendu est 184 000 Ar. | `c5bf915` |
| 3 | `c74da87` | concurrence n'est pas dans src |  |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `c82b55e` |
| 2 | `niveau-2` | `020bda2` |
| 3 | `niveau-3` | `94df38e` |