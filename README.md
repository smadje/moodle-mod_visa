# mod_visa — Visas oraux pour Moodle

Module d'activité Moodle qui gère des **points de contrôle oraux (« visas »)** dans une séquence :
l'étudiant demande son visa depuis la page du cours, l'enseignant le valide à l'oral, et la
correction de l'exercice ne s'ouvre qu'une fois le visa obtenu.

## Fonctionnement

- Bouton de visa par exercice, directement sur la page du cours (l'étudiant ne quitte pas la page).
- File d'attente des demandes côté enseignant ; une seconde demande pendant qu'une première est
  en attente marque celle-ci comme urgente.
- Nombre de tentatives et points par visa paramétrables (barème par tentative).
- Blocage sélectif : les énoncés suivants restent visibles, seule la correction de l'exercice
  concerné est verrouillée. Tentatives épuisées : 0 point et la correction s'ouvre.
- Clôture sans visa : pour l'étudiant qui n'a pas demandé son visa, l'enseignant attribue une note
  (0 par défaut), ferme le visa et ouvre la correction pour lui seul, au cas par cas ou en groupe
  depuis la grille de suivi.
- Absence : le bouton « ABS » ferme le visa, ouvre la correction et sort le visa du calcul ; la note
  est ramenée au total de l'activité et affichée en orange.
- Pièces jointes au corrigé (PDF, classeur, plan…), verrouillées comme le corrigé lui-même.
- Sauvegarde/restauration et API de confidentialité pris en charge.

## Installation

1. Copier le contenu de ce dépôt dans `mod/visa` (ou installer le ZIP depuis
   *Administration du site > Plugins > Installer des plugins*).
2. Terminer l'installation depuis les notifications d'administration.

Version minimale : Moodle 5.0.

## Licence

GNU GPL v3 ou ultérieure.
