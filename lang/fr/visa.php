<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings of the mod_visa module (fr).
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['absentbutton'] = 'Absent (ABS)';
$string['absentdone'] = '{$a->name} — {$a->visa} : noté absent, corrigé ouvert, visa retiré du calcul de la note.';
$string['absenthelp'] = 'ABS (absent) : le visa est fermé, le corrigé s\'ouvre pour cet étudiant et le visa ne compte pas dans sa note, qui est ramenée au total de l\'activité.';
$string['absentinfo'] = 'Tu étais absent : ce visa ne compte pas dans ta note. Le corrigé est ouvert pour que tu puisses rattraper.';
$string['absentquick'] = 'ABS';
$string['addcheckpoint'] = 'Ajouter un point de contrôle';
$string['alreadydecided'] = 'Cette demande a déjà été traitée.';
$string['answerkey'] = 'Corrigé';
$string['answerkey_help'] = 'Corrigé de l\'exercice sous visa. Il n\'est envoyé à l\'étudiant qu\'une fois son visa validé, ses essais épuisés, son visa clôturé par l\'enseignant ou le corrigé dévoilé à la classe.';
$string['answerkeyfiles'] = 'Pièces jointes du corrigé';
$string['answerkeyfiles_help'] = 'Fichiers à télécharger joints au corrigé (PDF, classeur, plan…), 20 au maximum. Ils sont verrouillés comme le corrigé : l\'étudiant ne peut les voir ni les télécharger tant que le corrigé n\'est pas ouvert pour lui.';
$string['answerkeyfilescount'] = '{$a} pièce(s) jointe(s)';
$string['answerkeylocked'] = 'Corrigé verrouillé : il s\'ouvrira quand ton visa sera traité.';
$string['attempt'] = 'Essai';
$string['attemptgivenback'] = 'Un essai a été rendu.';
$string['attemptpoints'] = 'Essai {$a->n} : {$a->points}';
$string['attemptsleft'] = 'Essais restants : {$a}';
$string['attemptsused'] = '{$a} essai(s) utilisé(s)';
$string['attemptsusedof'] = 'Essais utilisés : {$a->used} / {$a->max}';
$string['backtogrid'] = 'Retour à la grille';
$string['cancelrequest'] = 'Annuler ma demande';
$string['cancelrequestteacher'] = 'Annuler la demande';
$string['checkpointdeleted'] = 'Point de contrôle supprimé.';
$string['checkpointname'] = 'Intitulé';
$string['checkpointname_help'] = 'Par exemple « Visa exercice 4 ».';
$string['checkpointsaved'] = 'Point de contrôle enregistré.';
$string['checkpointsinfo'] = 'Les points de contrôle (intitulé, barème, corrigé) se règlent dans l\'activité, onglet « Points de contrôle ».';
$string['closebutton'] = 'Clôturer le visa et ouvrir le corrigé';
$string['closedinfo'] = 'Visa clôturé par l\'enseignant : {$a} point(s). Le corrigé est ouvert pour que tu puisses avancer.';
$string['closedone'] = '{$a->name} — {$a->visa} : visa clôturé avec {$a->points} point(s), corrigé ouvert.';
$string['closeedit'] = 'Modifier la note de clôture';
$string['closegroup'] = 'Clôturer les sans-visa ({$a})';
$string['closegroupall'] = 'Tout cocher / tout décocher';
$string['closegroupdone'] = 'Visa clôturé pour {$a} étudiant(s) : note enregistrée et corrigé ouvert.';
$string['closegroupinfo'] = 'Les étudiants cochés reçoivent la note ci-dessous sur ce visa, ne peuvent plus le demander, et le corrigé s\'ouvre pour eux. Décoche ceux à ne pas clôturer (absents, par exemple).';
$string['closegroupnone'] = 'Aucun étudiant à clôturer sur ce visa.';
$string['closegrouppending'] = '{$a} étudiant(s) ont une demande en attente dans la file : ils ne sont pas concernés.';
$string['closegroupsubmit'] = 'Clôturer pour les étudiants cochés';
$string['closegrouptitle'] = 'Clôturer les sans-visa — {$a}';
$string['closehelp'] = 'Pour un étudiant qui n\'a pas demandé son visa : la note est attribuée, le visa ne peut plus être demandé et le corrigé s\'ouvre pour lui seul. « Remettre ce visa à zéro » annule la clôture.';
$string['closepoints'] = 'Note sur {$a}';
$string['closepointsinvalid'] = 'Note invalide : saisis un nombre positif ou nul, par exemple 0 ou 0,5.';
$string['closequick'] = 'Clôturer';
$string['closerequests'] = 'Fermer les demandes';
$string['closetitle'] = 'Clôturer sans visa';
$string['closeupdate'] = 'Enregistrer la note';
$string['code'] = 'Repère';
$string['code_help'] = 'Nom court du visa (lettres, chiffres, tirets), par exemple « ex4 ». Pour afficher le bouton de ce visa dans le support, écris [[visa:ex4]] à l\'endroit voulu d\'une « Zone texte et média », sous l\'exercice concerné.';
$string['codetaken'] = 'Ce repère est déjà utilisé par un autre visa de ce cours.';
$string['commentplaceholder'] = 'Commentaire (facultatif)';
$string['confirmdeletecp'] = 'Supprimer le point de contrôle « {$a} » ? Les demandes, les résultats et le corrigé associés seront supprimés définitivement.';
$string['confirmreset'] = 'Remettre ce visa à zéro pour cet étudiant ? Ses essais et ses points sur ce visa seront effacés ; l\'historique des demandes est conservé.';
$string['confirmreveal'] = 'Dévoiler à toute la classe le corrigé de « {$a} » ? Les demandes en attente sur ce visa seront clôturées sans consommer d\'essai, et les visas non validés resteront à 0.';
$string['confirmrevealall'] = 'Dévoiler tous les corrigés à toute la classe ? Les demandes en attente seront clôturées sans consommer d\'essai, et les visas non validés resteront à 0.';
$string['decidedat'] = 'Traité le';
$string['decidedby'] = 'Par';
$string['decision'] = 'Décision';
$string['decisionretry'] = 'Visa renvoyé : un essai consommé.';
$string['decisionvalidated'] = 'Visa validé.';
$string['editcheckpoint'] = 'Modifier le point de contrôle';
$string['exhaustedinfo'] = 'Essais épuisés : 0 point pour ce visa. Le corrigé est ouvert pour que tu puisses avancer.';
$string['expected'] = 'Attendu du visa';
$string['expected_help'] = 'Ce que l\'étudiant doit savoir présenter pour obtenir le visa. Ce texte est visible par l\'étudiant.';
$string['giveback'] = 'Rendre un essai';
$string['gradeadjusted'] = 'Note recalculée (absence) : les visas « Absent » ne comptent pas.';
$string['history'] = 'Historique';
$string['labelcolon'] = '{$a} :';
$string['marker'] = 'Repère à écrire dans le support';
$string['markerinfo'] = 'Pour afficher un visa dans le support, écris son repère à l\'endroit voulu d\'une « Zone texte et média », sous l\'exercice. Le bouton de demande, l\'état du visa et le corrigé s\'afficheront à cet endroit, sans que l\'étudiant quitte la page du cours.';
$string['markerunknown'] = 'Repère de visa inconnu : « {$a} ». Vérifie le repère dans l\'onglet « Points de contrôle » de l\'activité Visas. (Message visible par les enseignants seulement.)';
$string['memo'] = 'Aide-mémoire enseignant';
$string['memo_help'] = 'Questions à poser et points à vérifier. Ce texte s\'affiche dans la file d\'attente et n\'est jamais visible par l\'étudiant.';
$string['modulename'] = 'Visas';
$string['modulename_help'] = 'L\'activité Visas numérise les visas oraux aux points de contrôle d\'une séquence : l\'étudiant demande son visa, l\'enseignant le traite depuis une file d\'attente, et le corrigé de l\'exercice ne s\'ouvre qu\'une fois le visa traité.';
$string['modulenameplural'] = 'Visas';
$string['noanswerkey'] = 'Aucun corrigé n\'a été déposé pour ce visa.';
$string['nocheckpoints'] = 'Aucun visa n\'est encore défini pour cette séquence.';
$string['nocheckpointsteacher'] = 'Aucun point de contrôle pour l\'instant. Ajoute-les dans l\'onglet « Points de contrôle ».';
$string['nohistory'] = 'Aucune demande pour ce visa.';
$string['nostudents'] = 'Aucun étudiant inscrit dans ce cours.';
$string['openrequests'] = 'Ouvrir les demandes';
$string['pendinginfo'] = 'Demande envoyée. Position dans la file : {$a}. Continue sur la suite en attendant.';
$string['pluginadministration'] = 'Administration des visas';
$string['pluginname'] = 'Visas';
$string['pointsobtained'] = 'Points : {$a}';
$string['privacy:metadata:visa_request'] = 'Demandes de visa déposées par les étudiants et décisions des enseignants.';
$string['privacy:metadata:visa_request:attempt'] = 'Le numéro de l\'essai.';
$string['privacy:metadata:visa_request:comment'] = 'Le commentaire de l\'enseignant.';
$string['privacy:metadata:visa_request:decidedby'] = 'L\'utilisateur qui a pris la décision.';
$string['privacy:metadata:visa_request:status'] = 'L\'état de la demande.';
$string['privacy:metadata:visa_request:timecreated'] = 'La date de la demande.';
$string['privacy:metadata:visa_request:timedecided'] = 'La date de la décision.';
$string['privacy:metadata:visa_request:userid'] = 'L\'étudiant qui a demandé le visa.';
$string['privacy:metadata:visa_result'] = 'État courant de chaque étudiant sur chaque visa.';
$string['privacy:metadata:visa_result:attemptsused'] = 'Le nombre d\'essais consommés.';
$string['privacy:metadata:visa_result:points'] = 'Les points obtenus.';
$string['privacy:metadata:visa_result:status'] = 'L\'état du visa.';
$string['privacy:metadata:visa_result:userid'] = 'L\'étudiant concerné.';
$string['qstatus0'] = 'En attente';
$string['qstatus1'] = 'Validé';
$string['qstatus2'] = 'À reprendre';
$string['qstatus3'] = 'Annulée par l\'étudiant';
$string['qstatus4'] = 'Annulée par l\'enseignant';
$string['qstatus5'] = 'Clôturée par le dévoilement';
$string['qstatus6'] = 'Clôturé par l\'enseignant (note saisie)';
$string['qstatus7'] = 'Absent';
$string['queuecount'] = 'Demandes en attente : {$a}';
$string['queueempty'] = 'Aucune demande en attente.';
$string['queueline'] = 'Essai {$a->attempt} / {$a->max} · {$a->points} point(s) en jeu · attend depuis {$a->minutes} min';
$string['request_already'] = 'Ta demande est déjà dans la file.';
$string['request_closed'] = 'Les demandes de visa sont fermées.';
$string['request_done'] = 'Ce visa est déjà traité.';
$string['request_ok'] = 'Demande de visa envoyée.';
$string['request_revealed'] = 'Le corrigé de ce visa a été dévoilé : il ne peut plus être demandé.';
$string['request_urgent'] = 'Une seule demande à la fois : ta demande en cours est maintenant signalée comme urgente.';
$string['requestcancelled'] = 'Demande annulée, sans essai consommé.';
$string['requestedat'] = 'Demandé le';
$string['requestsclosed'] = 'Les demandes de visa sont fermées pour le moment.';
$string['requestsopen'] = 'Demandes de visa ouvertes';
$string['requestsopen_help'] = 'Si la case est décochée, les étudiants voient leurs visas mais ne peuvent plus en demander. Se règle aussi d\'un clic depuis la file d\'attente.';
$string['requestsopenno'] = 'Demandes fermées';
$string['requestsopenyes'] = 'Demandes ouvertes';
$string['requestvisa'] = 'Je demande le visa';
$string['resetresult'] = 'Remettre ce visa à zéro';
$string['resetvisa'] = 'Supprimer toutes les demandes et tous les résultats des visas';
$string['resultreset'] = 'Visa remis à zéro.';
$string['retry'] = 'À reprendre';
$string['reveal'] = 'Dévoiler';
$string['revealall'] = 'Tout dévoiler';
$string['revealdone'] = 'Corrigé(s) dévoilé(s) à la classe.';
$string['revealedbadge'] = 'Corrigé dévoilé';
$string['scale'] = 'Barème par essai';
$string['scale_help'] = 'Points attribués selon l\'essai auquel le visa est validé, séparés par des points-virgules. Exemple : « 2 ; 1 ; 0,5 » donne 2 points au premier essai, 1 au deuxième, 0,5 au troisième. Le nombre de valeurs fixe le nombre d\'essais. Une fois les essais épuisés, le visa vaut 0 et le corrigé s\'ouvre.';
$string['scaleinvalid'] = 'Barème invalide : saisis des nombres positifs séparés par des points-virgules, par exemple « 2 ; 1 ; 0,5 ».';
$string['statusabsent'] = 'Absent';
$string['statusclosed'] = 'Clôturé';
$string['statusexhausted'] = 'Essais épuisés';
$string['statuspending'] = 'En attente';
$string['statusretry'] = 'À reprendre';
$string['statustodo'] = 'À demander';
$string['statusvalidated'] = 'Validé';
$string['student'] = 'Étudiant';
$string['tabcheckpoints'] = 'Points de contrôle';
$string['tabgrid'] = 'Grille de suivi';
$string['tabqueue'] = 'File d\'attente';
$string['teachercomment'] = 'Commentaire';
$string['teacherpreview'] = 'Vue enseignant';
$string['total'] = 'Total';
$string['unreveal'] = 'Reverrouiller';
$string['unrevealall'] = 'Tout reverrouiller';
$string['unrevealdone'] = 'Corrigé(s) reverrouillé(s).';
$string['urgent'] = 'Urgent';
$string['urgentinfo'] = 'Ta demande est signalée comme urgente.';
$string['validate'] = 'Valider';
$string['validatedinfo'] = 'Visa validé à l\'essai {$a->attempt} : {$a->points} point(s).';
$string['visa:addinstance'] = 'Ajouter une activité Visas';
$string['visa:grant'] = 'Traiter les demandes de visa';
$string['visa:manage'] = 'Gérer les points de contrôle et les corrigés';
$string['visa:request'] = 'Demander un visa';
$string['visa:view'] = 'Voir les visas';
$string['visa:viewreport'] = 'Voir la grille de suivi';
$string['yourtotal'] = 'Tes points : {$a->points} / {$a->max}';
$string['yourtotaladjusted'] = 'Ta note : {$a->grade} / {$a->max}';
$string['yourtotaladjustedinfo'] = 'Note recalculée : les visas où tu étais absent ne comptent pas.';
