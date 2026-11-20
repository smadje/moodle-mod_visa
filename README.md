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
- Sauvegarde/restauration et API de confidentialité pris en charge.

## Installation

1. Copier le contenu de ce dépôt dans `mod/visa` (ou installer le ZIP depuis
   *Administration du site > Plugins > Installer des plugins*).
2. Terminer l'installation depuis les notifications d'administration.

Version minimale : Moodle 5.0.

## Licence

GNU GPL v3 ou ultérieure.
