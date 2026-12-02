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

namespace mod_visa\local;

/**
 * Regles de gestion des visas : demandes, decisions, points, devoilement.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** Etat d'un resultat : visa pas encore demande. */
    const R_TODO = 0;
    /** Etat d'un resultat : demande en attente. */
    const R_PENDING = 1;
    /** Etat d'un resultat : renvoye, a reprendre. */
    const R_RETRY = 2;
    /** Etat d'un resultat : visa valide. */
    const R_VALIDATED = 3;
    /** Etat d'un resultat : essais epuises. */
    const R_EXHAUSTED = 4;
    /** Etat d'un resultat : cloture par l'enseignant avec une note saisie a la main. */
    const R_CLOSED = 5;
    /** Etat d'un resultat : etudiant absent, visa sorti du calcul de la note. */
    const R_ABSENT = 6;

    /** Etat d'une demande : en attente. */
    const Q_PENDING = 0;
    /** Etat d'une demande : validee. */
    const Q_VALIDATED = 1;
    /** Etat d'une demande : renvoyee. */
    const Q_RETRY = 2;
    /** Etat d'une demande : annulee par l'etudiant. */
    const Q_CANCELLED_STUDENT = 3;
    /** Etat d'une demande : annulee par l'enseignant. */
    const Q_CANCELLED_TEACHER = 4;
    /** Etat d'une demande : cloturee par le devoilement. */
    const Q_CLOSED_REVEAL = 5;
    /** Etat d'une demande : visa cloture par l'enseignant avec une note. */
    const Q_CLOSED_MANUAL = 6;
    /** Etat d'une demande : etudiant note absent par l'enseignant. */
    const Q_ABSENT = 7;

    /**
     * Transforme la saisie d'un bareme ("2 ; 1 ; 0,5") en liste de points.
     *
     * @param string $scale
     * @return float[]|null null si la saisie est invalide
     */
    public static function parse_scale(string $scale): ?array {
        $parts = explode(';', $scale);
        $values = [];
        foreach ($parts as $part) {
            $part = str_replace(',', '.', trim($part));
            if ($part === '') {
                continue;
            }
            if (!is_numeric($part) || (float)$part < 0) {
                return null;
            }
            $values[] = (float)$part;
        }
        if (!$values || count($values) > 20) {
            return null;
        }
        return $values;
    }

    /**
     * Met en forme une liste de points pour l'enregistrement.
     *
     * @param float[] $values
     * @return string
     */
    public static function normalise_scale(array $values): string {
        return implode(';', array_map(fn($v) => rtrim(rtrim(sprintf('%.3F', $v), '0'), '.'), $values));
    }

    /**
     * Affiche un nombre de points a la francaise, sans zeros inutiles.
     *
     * @param float $points
     * @return string
     */
    public static function format_points(float $points): string {
        return format_float($points, 3, true, true);
    }

    /**
     * Bareme d'un point de controle.
     *
     * @param \stdClass $checkpoint
     * @return float[]
     */
    public static function scale_of(\stdClass $checkpoint): array {
        return self::parse_scale($checkpoint->scale) ?? [0.0];
    }

    /**
     * Points de controle d'une activite, dans l'ordre.
     *
     * @param int $visaid
     * @return \stdClass[]
     */
    public static function checkpoints(int $visaid): array {
        global $DB;
        return $DB->get_records('visa_checkpoint', ['visaid' => $visaid], 'sortorder ASC, id ASC');
    }

    /**
     * Note maximale de l'activite : somme des points de premier essai.
     *
     * @param int $visaid
     * @return float
     */
    public static function max_grade(int $visaid): float {
        $max = 0.0;
        foreach (self::checkpoints($visaid) as $checkpoint) {
            $max += self::scale_of($checkpoint)[0];
        }
        return $max;
    }

    /**
     * Resultat d'un etudiant sur un point de controle (objet vierge s'il n'existe pas).
     *
     * @param \stdClass $checkpoint
     * @param int $userid
     * @return \stdClass
     */
    public static function result(\stdClass $checkpoint, int $userid): \stdClass {
        global $DB;
        $result = $DB->get_record('visa_result', ['checkpointid' => $checkpoint->id, 'userid' => $userid]);
        if (!$result) {
            $result = (object)[
                'visaid' => $checkpoint->visaid,
                'checkpointid' => $checkpoint->id,
                'userid' => $userid,
                'status' => self::R_TODO,
                'attemptsused' => 0,
                'points' => 0,
                'timemodified' => 0,
            ];
        }
        return $result;
    }

    /**
     * Enregistre un resultat.
     *
     * @param \stdClass $result
     */
    protected static function save_result(\stdClass $result): void {
        global $DB;
        $result->timemodified = time();
        if (empty($result->id)) {
            $result->id = $DB->insert_record('visa_result', $result);
        } else {
            $DB->update_record('visa_result', $result);
        }
    }

    /**
     * Le visa est-il termine (valide, essais epuises ou cloture par l'enseignant) ?
     *
     * @param int $status etat du resultat
     * @return bool
     */
    public static function is_done(int $status): bool {
        return in_array($status, [self::R_VALIDATED, self::R_EXHAUSTED, self::R_CLOSED, self::R_ABSENT]);
    }

    /**
     * Le visa peut-il etre cloture d'office : ni termine, ni en attente dans la file ?
     *
     * @param int $status etat du resultat
     * @return bool
     */
    public static function is_closable_in_bulk(int $status): bool {
        return in_array($status, [self::R_TODO, self::R_RETRY]);
    }

    /**
     * Le corrige est-il ouvert pour cet etudiant ?
     *
     * @param \stdClass $checkpoint
     * @param \stdClass $result
     * @return bool
     */
    public static function is_unlocked(\stdClass $checkpoint, \stdClass $result): bool {
        return !empty($checkpoint->revealed) || self::is_done((int)$result->status);
    }

    /**
     * Demande en attente d'un etudiant dans l'activite, s'il y en a une.
     *
     * @param int $visaid
     * @param int $userid
     * @return \stdClass|null
     */
    public static function pending_request(int $visaid, int $userid): ?\stdClass {
        global $DB;
        $records = $DB->get_records(
            'visa_request',
            ['visaid' => $visaid, 'userid' => $userid, 'status' => self::Q_PENDING],
            'timecreated ASC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : null;
    }

    /**
     * File d'attente, les etudiants les plus en retard d'abord.
     *
     * Ordre : position du visa dans la sequence (le visa 1 passe avant le visa 2),
     * puis demandes urgentes, puis ordre d'arrivee. L'urgence ne departage donc
     * que les demandes portant sur le meme visa.
     *
     * @param int $visaid
     * @return \stdClass[] demandes indexees par id
     */
    public static function queue(int $visaid): array {
        global $DB;
        $queue = $DB->get_records(
            'visa_request',
            ['visaid' => $visaid, 'status' => self::Q_PENDING],
            'timecreated ASC, id ASC'
        );
        $positions = array_flip(array_keys(self::checkpoints($visaid)));
        uasort($queue, function ($a, $b) use ($positions) {
            return [$positions[$a->checkpointid] ?? PHP_INT_MAX, -(int)$a->urgent, (int)$a->timecreated, (int)$a->id]
                <=> [$positions[$b->checkpointid] ?? PHP_INT_MAX, -(int)$b->urgent, (int)$b->timecreated, (int)$b->id];
        });
        return $queue;
    }

    /**
     * Demande de visa par l'etudiant.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid
     * @return string code de resultat : ok, urgent, closed, revealed, done, already
     */
    public static function request(\stdClass $visa, \stdClass $checkpoint, int $userid): string {
        global $DB;
        if (empty($visa->requestsopen)) {
            return 'closed';
        }
        if (!empty($checkpoint->revealed)) {
            return 'revealed';
        }
        $result = self::result($checkpoint, $userid);
        if (self::is_done((int)$result->status)) {
            return 'done';
        }
        $pending = self::pending_request($visa->id, $userid);
        if ($pending) {
            if ((int)$pending->checkpointid === (int)$checkpoint->id) {
                return 'already';
            }
            // Une seule demande a la fois : la demande en cours devient urgente.
            $DB->set_field('visa_request', 'urgent', 1, ['id' => $pending->id]);
            return 'urgent';
        }
        $DB->insert_record('visa_request', (object)[
            'visaid' => $visa->id,
            'checkpointid' => $checkpoint->id,
            'userid' => $userid,
            'attempt' => $result->attemptsused + 1,
            'status' => self::Q_PENDING,
            'urgent' => 0,
            'comment' => null,
            'timecreated' => time(),
            'timedecided' => 0,
            'decidedby' => 0,
        ]);
        $result->status = self::R_PENDING;
        self::save_result($result);
        return 'ok';
    }

    /**
     * Etat de repli d'un resultat quand sa demande disparait sans decision.
     *
     * @param \stdClass $result
     * @return int
     */
    protected static function idle_status(\stdClass $result): int {
        return $result->attemptsused > 0 ? self::R_RETRY : self::R_TODO;
    }

    /**
     * Cloture une demande en attente sans consommer d'essai.
     *
     * @param \stdClass $request
     * @param int $status etat final de la demande
     * @param int $byuserid
     */
    public static function close_request(\stdClass $request, int $status, int $byuserid): void {
        global $DB;
        if ((int)$request->status !== self::Q_PENDING) {
            return;
        }
        $request->status = $status;
        $request->timedecided = time();
        $request->decidedby = $byuserid;
        $DB->update_record('visa_request', $request);
        $checkpoint = $DB->get_record('visa_checkpoint', ['id' => $request->checkpointid], '*', MUST_EXIST);
        $result = self::result($checkpoint, $request->userid);
        if ((int)$result->status === self::R_PENDING) {
            $result->status = self::idle_status($result);
            self::save_result($result);
        }
    }

    /**
     * Decision de l'enseignant sur un etudiant et un point de controle.
     *
     * S'il existe une demande en attente, elle est traitee ; sinon une ligne
     * d'historique est creee (visa accorde en passant dans les rangs).
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid etudiant
     * @param bool $validated true = valide, false = a reprendre
     * @param string $comment
     * @param int $byuserid enseignant
     * @return bool false si aucune decision n'etait possible
     */
    public static function decide(
        \stdClass $visa,
        \stdClass $checkpoint,
        int $userid,
        bool $validated,
        string $comment,
        int $byuserid
    ): bool {
        global $DB;
        $scale = self::scale_of($checkpoint);
        $result = self::result($checkpoint, $userid);
        if (in_array((int)$result->status, [self::R_VALIDATED, self::R_CLOSED, self::R_ABSENT])) {
            return false;
        }
        if ((int)$result->status === self::R_EXHAUSTED && !$validated) {
            return false;
        }
        $attempt = min($result->attemptsused + 1, count($scale));
        $now = time();
        $request = $DB->get_record(
            'visa_request',
            ['checkpointid' => $checkpoint->id, 'userid' => $userid, 'status' => self::Q_PENDING]
        );
        $data = [
            'attempt' => $attempt,
            'status' => $validated ? self::Q_VALIDATED : self::Q_RETRY,
            'comment' => trim($comment) === '' ? null : trim($comment),
            'timedecided' => $now,
            'decidedby' => $byuserid,
        ];
        if ($request) {
            foreach ($data as $key => $value) {
                $request->$key = $value;
            }
            $DB->update_record('visa_request', $request);
        } else {
            $DB->insert_record('visa_request', (object)($data + [
                'visaid' => $visa->id,
                'checkpointid' => $checkpoint->id,
                'userid' => $userid,
                'urgent' => 0,
                'timecreated' => $now,
            ]));
        }
        $result->attemptsused = $attempt;
        if ($validated) {
            $result->status = self::R_VALIDATED;
            $result->points = $scale[$attempt - 1];
        } else if ($attempt >= count($scale)) {
            $result->status = self::R_EXHAUSTED;
            $result->points = 0;
        } else {
            $result->status = self::R_RETRY;
            $result->points = 0;
        }
        self::save_result($result);
        self::push_grades($visa, $userid);
        return true;
    }

    /**
     * Cloture d'office le visa d'un etudiant avec une note saisie par l'enseignant.
     *
     * Sert pour l'etudiant qui n'a pas demande son visa : la note est attribuee
     * (0 par defaut), le visa ne peut plus etre demande et le corrige s'ouvre
     * pour cet etudiant. Un visa deja cloture peut etre cloture a nouveau pour
     * corriger la note. Aucun essai n'est consomme.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid etudiant
     * @param float $points note attribuee, bornee entre 0 et les points du premier essai
     * @param string $comment
     * @param int $byuserid enseignant
     * @return bool false si le visa est deja valide ou ses essais epuises
     */
    public static function close_with_grade(
        \stdClass $visa,
        \stdClass $checkpoint,
        int $userid,
        float $points,
        string $comment,
        int $byuserid
    ): bool {
        $points = max(0.0, min($points, self::scale_of($checkpoint)[0]));
        return self::close_by_teacher(
            $visa,
            $checkpoint,
            $userid,
            self::R_CLOSED,
            self::Q_CLOSED_MANUAL,
            $points,
            $comment,
            $byuserid
        );
    }

    /**
     * Note un etudiant absent sur un visa.
     *
     * Le visa est ferme, le corrige s'ouvre pour cet etudiant et le visa sort
     * du calcul de sa note : ni points obtenus, ni points possibles.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid etudiant
     * @param int $byuserid enseignant
     * @return bool false si le visa est deja valide ou ses essais epuises
     */
    public static function mark_absent(\stdClass $visa, \stdClass $checkpoint, int $userid, int $byuserid): bool {
        return self::close_by_teacher($visa, $checkpoint, $userid, self::R_ABSENT, self::Q_ABSENT, 0.0, '', $byuserid);
    }

    /**
     * Ferme d'office le visa d'un etudiant (cloture avec note ou absence).
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid etudiant
     * @param int $rstatus etat final du resultat
     * @param int $qstatus etat de la ligne d'historique
     * @param float $points
     * @param string $comment
     * @param int $byuserid enseignant
     * @return bool false si le visa est deja valide ou ses essais epuises
     */
    protected static function close_by_teacher(
        \stdClass $visa,
        \stdClass $checkpoint,
        int $userid,
        int $rstatus,
        int $qstatus,
        float $points,
        string $comment,
        int $byuserid
    ): bool {
        global $DB;
        $result = self::result($checkpoint, $userid);
        if (in_array((int)$result->status, [self::R_VALIDATED, self::R_EXHAUSTED])) {
            return false;
        }
        $now = time();
        $data = [
            'status' => $qstatus,
            'comment' => trim($comment) === '' ? null : trim($comment),
            'timedecided' => $now,
            'decidedby' => $byuserid,
        ];
        $request = $DB->get_record(
            'visa_request',
            ['checkpointid' => $checkpoint->id, 'userid' => $userid, 'status' => self::Q_PENDING]
        );
        if ($request) {
            foreach ($data as $key => $value) {
                $request->$key = $value;
            }
            $DB->update_record('visa_request', $request);
        } else {
            $DB->insert_record('visa_request', (object)($data + [
                'visaid' => $visa->id,
                'checkpointid' => $checkpoint->id,
                'userid' => $userid,
                'attempt' => $result->attemptsused,
                'urgent' => 0,
                'timecreated' => $now,
            ]));
        }
        $result->status = $rstatus;
        $result->points = $points;
        self::save_result($result);
        self::push_grades($visa, $userid);
        return true;
    }

    /**
     * Note d'un etudiant sur l'activite, visas « Absent » sortis du calcul.
     *
     * Sans absence, la note est la somme des points. Avec des absences, elle est
     * ramenee au total de l'activite : points obtenus / points possibles hors
     * visas absents x total. Absent a tous les visas : pas de note.
     *
     * @param \stdClass[] $checkpoints points de controle de l'activite
     * @param \stdClass[] $results resultats de l'etudiant, indexes par id de point de controle
     * @return \stdClass points, max, possible, grade (null = pas de note), adjusted
     */
    public static function grade_summary(array $checkpoints, array $results): \stdClass {
        $max = 0.0;
        $excluded = 0.0;
        $points = 0.0;
        foreach ($checkpoints as $checkpoint) {
            $first = self::scale_of($checkpoint)[0];
            $max += $first;
            $result = $results[$checkpoint->id] ?? null;
            if ($result && (int)$result->status === self::R_ABSENT) {
                $excluded += $first;
            } else if ($result) {
                $points += (float)$result->points;
            }
        }
        $possible = $max - $excluded;
        $adjusted = $excluded > 0;
        if (!$adjusted) {
            $grade = $points;
        } else if ($possible > 0) {
            $grade = round($points / $possible * $max, 5);
        } else {
            $grade = null;
        }
        return (object)['points' => $points, 'max' => $max, 'possible' => $possible,
            'grade' => $grade, 'adjusted' => $adjusted];
    }

    /**
     * Note d'un etudiant sur l'activite (voir grade_summary).
     *
     * @param int $visaid
     * @param int $userid
     * @return \stdClass
     */
    public static function user_grade(int $visaid, int $userid): \stdClass {
        global $DB;
        $results = [];
        foreach ($DB->get_records('visa_result', ['visaid' => $visaid, 'userid' => $userid]) as $result) {
            $results[$result->checkpointid] = $result;
        }
        return self::grade_summary(self::checkpoints($visaid), $results);
    }

    /**
     * Commentaire laisse par l'enseignant a la cloture d'office, s'il y en a un.
     *
     * @param \stdClass $checkpoint
     * @param int $userid
     * @return string
     */
    public static function closing_comment(\stdClass $checkpoint, int $userid): string {
        global $DB;
        $records = $DB->get_records('visa_request', ['checkpointid' => $checkpoint->id, 'userid' => $userid,
            'status' => self::Q_CLOSED_MANUAL], 'timedecided DESC, id DESC', '*', 0, 1);
        $last = reset($records);
        return $last ? trim((string)$last->comment) : '';
    }

    /**
     * Lit une note saisie a la main ("1,5" ou "1.5").
     *
     * @param string $raw
     * @return float|null null si la saisie n'est pas un nombre positif ou nul
     */
    public static function parse_points(string $raw): ?float {
        $raw = str_replace(',', '.', trim($raw));
        if ($raw === '') {
            return 0.0;
        }
        if (!is_numeric($raw) || (float)$raw < 0) {
            return null;
        }
        return (float)$raw;
    }

    /**
     * Rend un essai a un etudiant (correction d'une erreur de saisie).
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid
     */
    public static function give_back_attempt(\stdClass $visa, \stdClass $checkpoint, int $userid): void {
        $result = self::result($checkpoint, $userid);
        if (
            empty($result->id) || $result->attemptsused < 1
                || in_array((int)$result->status, [self::R_PENDING, self::R_CLOSED, self::R_ABSENT])
        ) {
            return;
        }
        $result->attemptsused--;
        $result->points = 0;
        $result->status = self::idle_status($result);
        self::save_result($result);
        self::push_grades($visa, $userid);
    }

    /**
     * Remet a zero le visa d'un etudiant (l'historique des demandes est conserve).
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid
     * @param int $byuserid
     */
    public static function reset_result(\stdClass $visa, \stdClass $checkpoint, int $userid, int $byuserid): void {
        global $DB;
        $pending = $DB->get_record(
            'visa_request',
            ['checkpointid' => $checkpoint->id, 'userid' => $userid, 'status' => self::Q_PENDING]
        );
        if ($pending) {
            self::close_request($pending, self::Q_CANCELLED_TEACHER, $byuserid);
        }
        $result = self::result($checkpoint, $userid);
        if (empty($result->id)) {
            return;
        }
        $result->attemptsused = 0;
        $result->points = 0;
        $result->status = self::R_TODO;
        self::save_result($result);
        self::push_grades($visa, $userid);
    }

    /**
     * Devoile (ou re-verrouille) le corrige d'un point de controle pour toute la classe.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param bool $revealed
     * @param int $byuserid
     */
    public static function set_revealed(\stdClass $visa, \stdClass $checkpoint, bool $revealed, int $byuserid): void {
        global $DB;
        if ($revealed) {
            $pendings = $DB->get_records(
                'visa_request',
                ['checkpointid' => $checkpoint->id, 'status' => self::Q_PENDING]
            );
            foreach ($pendings as $pending) {
                self::close_request($pending, self::Q_CLOSED_REVEAL, $byuserid);
            }
        }
        $DB->set_field('visa_checkpoint', 'revealed', $revealed ? 1 : 0, ['id' => $checkpoint->id]);
        $checkpoint->revealed = $revealed ? 1 : 0;
    }

    /**
     * Total des points d'un etudiant dans l'activite.
     *
     * @param int $visaid
     * @param int $userid
     * @return float
     */
    public static function total_points(int $visaid, int $userid): float {
        global $DB;
        return (float)$DB->get_field_sql(
            'SELECT COALESCE(SUM(points), 0) FROM {visa_result} WHERE visaid = ? AND userid = ?',
            [$visaid, $userid]
        );
    }

    /**
     * Envoie les notes au carnet de notes.
     *
     * @param \stdClass $visa
     * @param int $userid 0 = tous
     */
    public static function push_grades(\stdClass $visa, int $userid = 0): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/visa/lib.php');
        visa_update_grades($visa, $userid);
    }

    /**
     * Un repere est-il deja utilise par un autre point de controle du cours ?
     *
     * @param int $courseid
     * @param string $code
     * @param int $exceptid point de controle a ignorer
     * @return bool
     */
    public static function code_taken(int $courseid, string $code, int $exceptid = 0): bool {
        global $DB;
        return $DB->record_exists_sql('SELECT 1 FROM {visa_checkpoint} c JOIN {visa} v ON v.id = c.visaid
                                        WHERE v.course = ? AND c.code = ? AND c.id <> ?', [$courseid, $code, $exceptid]);
    }

    /**
     * Propose un repere libre pour un nouveau point de controle (v1, v2...).
     *
     * @param int $courseid
     * @return string
     */
    public static function suggest_code(int $courseid): string {
        $number = 1;
        while (self::code_taken($courseid, 'v' . $number)) {
            $number++;
        }
        return 'v' . $number;
    }

    /**
     * Supprime un point de controle et tout ce qui en depend.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param \context_module $context
     */
    public static function delete_checkpoint(\stdClass $visa, \stdClass $checkpoint, \context_module $context): void {
        global $DB;
        $DB->delete_records('visa_request', ['checkpointid' => $checkpoint->id]);
        $DB->delete_records('visa_result', ['checkpointid' => $checkpoint->id]);
        $DB->delete_records('visa_checkpoint', ['id' => $checkpoint->id]);
        get_file_storage()->delete_area_files($context->id, 'mod_visa', 'corrige', $checkpoint->id);
        get_file_storage()->delete_area_files($context->id, 'mod_visa', 'corrigefiles', $checkpoint->id);
        self::push_grades($visa);
    }

    /**
     * Echange la position d'un point de controle avec son voisin.
     *
     * @param \stdClass $visa
     * @param int $checkpointid
     * @param int $direction -1 = monter, 1 = descendre
     */
    public static function move_checkpoint(\stdClass $visa, int $checkpointid, int $direction): void {
        global $DB;
        $ids = array_keys(self::checkpoints($visa->id));
        $index = array_search($checkpointid, $ids);
        $target = $index + $direction;
        if ($index === false || $target < 0 || $target >= count($ids)) {
            return;
        }
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        foreach ($ids as $position => $id) {
            $DB->set_field('visa_checkpoint', 'sortorder', $position + 1, ['id' => $id]);
        }
    }
}
