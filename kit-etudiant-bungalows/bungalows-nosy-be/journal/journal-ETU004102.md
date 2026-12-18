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
| 1 | 18/12 12h45 | 1 | Validation de la date (R1) | 23de39a | refus: La date d&#039;arrivée est invalide. ou La date de départ est invalide. ou L'arrivée ne peut pas être dans le passé. ou Le départ doit être strictement après l'arrivée. | |
| 2 | 18/12 13h11 | 1 | Validation de la capacité (R3) | 634d3cd | refus: Capacité dépassée : 3 places nécessaires pour 2. | |
| 3 | 18/12 13h30 | 1 | Validation du séjour (R4) | 987f65e | refus: Un séjour dure 30 nuits au plus (35 demandées). ou Il faut au moins un adulte. | |
| 4 | 18/12 13h49 | 2 | mise en place des Saisons (R5) | a549eda | 2027-04-30 => 100, 2027-05-01 => 120, 2027-07-14 => 120,2027-07-15 => 150,2027-09-15 => 150,2027-09-16 => 120,2027-11-30 => 120,2027-12-01 => 100,2027-12-14 => 100,2027-12-15 => 150,2028-01-05 => 150,2028-01-06 => 100 | |
| 5 | 18/12 14h47 | 2 | c8c0a19 | Tarification Week-end  (R6) | jonathan@jonathan-Lecoo-N156C:~/Bureau/web_avance_mr_rojo/bungalows/kit-etudiant-bungalows/bungalows-nosy-be$ php -r 'require "vendor/autoload.php"; $d = Bungalows\Model\Tarif::detail(180000, "2027-02-04", "2027-02-07"); echo Bungalows\Model\Tarif::sousTotal($d), "\n";' 2>/dev/null -->612000 | |
| 6 | 18/12 15h00 | 2 | c8133ca | Séjour minimal (R7) | 24 → 27 déc 2027	Séjour minimal : 5 nuits (3 demandées) | |
| 7 | 18/12 15h30 | 3 | e01bb26 | pénalité d'annulation (R13) | 2026-12-27 => {"jours_avant":14,"pourcentage":0,"penalite":0,"remboursement":137000,"reste_du":0} | |
| 8 | 18/12 16h00 | 3 | d1e75fd | seuils doublés (R14) | 2027-07-28 => {"jours_avant":13,"pourcentage":70,"penalite":1020600,"remboursement":0,"reste_du":582600} | |
| 9 | | | | | | |
| 10 | | | | | | |
| 11 | | | | | | |
| 12 | | | | | | |
| 13 | | | | | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | bc0036d | ca condition dans Disponibilite est bonne  | |
| 2 | 88d553b | Dans calculerAcompte(), la ligne intdiv($net * 30 + 999, 1000) * 1000 calcule en réalité 3 % du net et non 30 %. Pour 30 % arrondi au millier supérieur, il faut écrire intdiv($net * 30 + 99999, 100000) * 1000. Avec le net de l'exemple A (612 000 Ar), la version actuelle donne le net entier à cause du min(), alors que le résultat attendu est 184 000 Ar. | c5bf915 |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | c82b55e |
| 2 | `niveau-2` | 020bda2 |
| 3 | `niveau-3` | |
