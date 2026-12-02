# mod_visa — Visas oraux pour Moodle

*[English version](README.md)*

Module d'activité Moodle qui gère des **points de contrôle oraux (« visas »)** dans une séquence :
l'étudiant demande son visa depuis la page du cours, l'enseignant le valide à l'oral, et la
correction de l'exercice ne s'ouvre qu'une fois le visa traité.

Version actuelle : **1.0.0** (Moodle 5.0 à 5.3).

## Captures d'écran

Les captures montrent l'interface en anglais ; le plugin est aussi disponible en français.

| Enseignant | Étudiant |
| --- | --- |
| ![File d'attente des demandes de visa](.github/screenshots/01_queue.png)<br>*La file d'attente : qui aller voir ensuite* | ![Bouton de demande sur la page du cours](.github/screenshots/07_student_request_button.png)<br>*La demande de visa depuis la page du cours* |
| ![Grille de suivi de la classe](.github/screenshots/02_tracking_grid.png)<br>*La grille de suivi de la classe* | ![Corrigé ouvert après le visa](.github/screenshots/08_student_answer_key_open.png)<br>*Le corrigé s'ouvre une fois le visa traité* |

## Principe

1. L'enseignant crée une activité « Visas » dans le cours et y définit ses points de contrôle
   (un par exercice à faire viser).
2. Il écrit le repère de chaque visa, par exemple `[[visa:ex4]]`, sous l'exercice concerné dans
   une « Zone texte et média » de la page du cours.
3. À cet endroit, l'étudiant voit l'état de son visa et le bouton « Je demande le visa ».
   Il ne quitte jamais la page du cours.
4. L'enseignant traite les demandes depuis la file d'attente : « Valider » ou « À reprendre ».
5. Le corrigé de l'exercice s'affiche sous le bouton dès que le visa est traité.

Le blocage est sélectif : les énoncés suivants restent visibles, seul le corrigé de l'exercice
sous visa est verrouillé.

## Points de contrôle

Chaque point de contrôle se règle dans l'onglet « Points de contrôle » de l'activité :

| Champ | Rôle |
| --- | --- |
| Intitulé | Nom affiché, par exemple « Visa exercice 4 ». |
| Repère | Nom court à écrire dans le support : `[[visa:repère]]`. Unique dans le cours. |
| Barème par essai | Points selon l'essai de validation, par exemple `2 ; 1 ; 0,5`. Le nombre de valeurs fixe le nombre d'essais. |
| Attendu du visa | Ce que l'étudiant doit savoir présenter. Visible par l'étudiant. |
| Aide-mémoire enseignant | Questions à poser, points à vérifier. Jamais visible par l'étudiant. |
| Corrigé | Texte mis en forme, avec images. |
| Pièces jointes du corrigé | Fichiers à télécharger (PDF, classeur, plan…), 20 au maximum. |

Le corrigé et ses pièces jointes sont verrouillés ensemble : tant que le corrigé n'est pas
ouvert pour un étudiant, il ne peut ni le lire ni télécharger les fichiers, même avec le lien
direct.

## Côté étudiant

- Un visa à la fois : une seconde demande pendant qu'une première est en attente marque
  celle-ci comme **urgente**.
- La position dans la file est affichée ; la demande peut être annulée sans perdre d'essai.
- Après un « À reprendre », le commentaire de l'enseignant s'affiche et un essai est consommé.
- Essais épuisés : 0 point sur ce visa et le corrigé s'ouvre.

## Côté enseignant

### File d'attente

La file sert d'abord les étudiants les plus en retard. L'ordre est : position du visa dans la
séquence (une demande sur le visa 1 passe avant une demande sur le visa 2), puis demandes
urgentes, puis ordre d'arrivée. L'urgence ne départage donc que les demandes portant sur le
même visa. Chaque carte affiche l'aide-mémoire du visa, le numéro d'essai et les points en jeu. Trois décisions : « Valider », « À reprendre », « Annuler la
demande ». La file se met à jour toute seule.

### Grille de suivi

Étudiants en lignes, visas en colonnes, total en dernière colonne. Un clic sur une case ouvre
la fiche de l'étudiant pour ce visa (historique, validation en passant dans les rangs,
« Rendre un essai », « Remettre ce visa à zéro »).

### Clôture sans visa

Pour l'étudiant qui n'a pas demandé son visa (travail insuffisant, trop lent) :

- **Dans la grille** : chaque case « À demander » ou « À reprendre » propose un champ note
  (0 par défaut) et un bouton « Clôturer ».
- **En groupe** : le bouton « Clôturer les sans-visa » sous l'en-tête d'un visa ouvre une page
  avec la note commune et la liste des étudiants concernés, cochés par défaut. Ceux qui ont une
  demande en attente dans la file ne sont pas concernés.
- **Dans la fiche** : même action, avec un commentaire en plus.

Effet : la note est attribuée (plafonnée aux points du premier essai), le visa est fermé et
le corrigé s'ouvre pour cet étudiant seulement. Aucun essai n'est consommé.

### Absence (bouton « ABS »)

À côté de « Clôturer », dans la grille et dans la fiche. Le visa est fermé, le corrigé s'ouvre
pour l'étudiant et le visa **sort du calcul de sa note** :

    note = points obtenus ÷ points possibles hors visas « Absent » × total de l'activité

Exemple : 4 visas à 2,5 points, un étudiant absent à l'un d'eux obtient 5 points sur les trois
autres ; sa note est 5 ÷ 7,5 × 10 = 6,67 / 10. La note recalculée s'affiche en orange dans la
grille et pour l'étudiant, et le carnet de notes porte la mention « Note recalculée (absence) ».
Absent à tous les visas : pas de note.

### Annuler une clôture ou une absence

Dans la fiche de l'étudiant, « Remettre ce visa à zéro » : la note est retirée, le corrigé se
reverrouille et le visa peut de nouveau être demandé. Les essais déjà consommés sur ce visa
sont effacés ; l'historique des demandes est conservé.

### Dévoiler le corrigé à la classe

« Dévoiler » (un visa) ou « Tout dévoiler » ouvre le corrigé à tous les étudiants. Les demandes
en attente sont clôturées sans consommer d'essai et les visas non validés restent à 0.
« Reverrouiller » annule le dévoilement.

### Ouvrir et fermer les demandes

« Fermer les demandes » empêche les nouvelles demandes sans rien changer aux visas déjà traités.

## États d'un visa

| État | Corrigé | Compte dans la note |
| --- | --- | --- |
| À demander | Verrouillé | — |
| En attente | Verrouillé | — |
| À reprendre | Verrouillé | — |
| Validé | Ouvert | Points de l'essai de validation |
| Essais épuisés | Ouvert | 0 |
| Clôturé | Ouvert | Note saisie par l'enseignant |
| Absent | Ouvert | Non : visa sorti du calcul |

## Notes

La note de l'activité est la somme des points des visas, sur la somme des points de premier
essai. Elle est envoyée au carnet de notes à chaque décision.

## Droits

| Capacité | Rôles par défaut | Permet |
| --- | --- | --- |
| `mod/visa:view` | Étudiant, enseignants | Voir les visas |
| `mod/visa:request` | Étudiant | Demander un visa |
| `mod/visa:grant` | Enseignants | Traiter les demandes, clôturer, noter absent, dévoiler |
| `mod/visa:viewreport` | Enseignants | Voir la grille de suivi |
| `mod/visa:manage` | Enseignant éditeur | Gérer les points de contrôle et les corrigés |

## Installation

1. Copier le contenu de ce dépôt dans `mod/visa` (ou installer le ZIP depuis
   *Administration du site > Plugins > Installer des plugins*).
2. Terminer l'installation depuis les notifications d'administration.

Un site resté sur une bêta antérieure doit d'abord passer par le build 2026120207 (premier build
1.0-beta5), qui renomme les champs et zones de fichiers du corrigé. Les sauvegardes de cours
faites avant ce build ne sont plus restaurables.

Sauvegarde/restauration (corrigés et pièces jointes compris), remise à zéro du cours et API de
confidentialité sont pris en charge.

## Historique

- **1.0.0** : première version stable. Testée sur Moodle 5.0 à 5.3, avec PostgreSQL et MariaDB.
- **1.0-beta5** : commentaires et noms internes du code en anglais (les champs et zones de
  fichiers du corrigé sont renommés), README anglais, style de code Moodle. Aucun changement de
  fonctionnement.
- **1.0-beta4** : file d'attente triée par ordre des visas, pour servir d'abord les étudiants
  les plus en retard.
- **1.0-beta3** : clôture sans visa (fiche, grille, groupe), absence avec note recalculée,
  pièces jointes du corrigé.
- **1.0-beta2** : visa directement sur la page du cours (repère `[[visa:code]]`).

## Licence

GNU GPL v3 ou ultérieure. Voir [COPYING.txt](COPYING.txt).
