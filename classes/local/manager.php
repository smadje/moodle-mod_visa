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
 * Sign-off business rules: requests, decisions, points, reveal.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** Result status: sign-off not requested yet. */
    const R_TODO = 0;
    /** Result status: request pending. */
    const R_PENDING = 1;
    /** Result status: sent back, to be redone. */
    const R_RETRY = 2;
    /** Result status: sign-off validated. */
    const R_VALIDATED = 3;
    /** Result status: no attempts left. */
    const R_EXHAUSTED = 4;
    /** Result status: closed by the teacher with a grade entered by hand. */
    const R_CLOSED = 5;
    /** Result status: student absent, sign-off left out of the grade. */
    const R_ABSENT = 6;

    /** Request status: pending. */
    const Q_PENDING = 0;
    /** Request status: validated. */
    const Q_VALIDATED = 1;
    /** Request status: sent back. */
    const Q_RETRY = 2;
    /** Request status: cancelled by the student. */
    const Q_CANCELLED_STUDENT = 3;
    /** Request status: cancelled by the teacher. */
    const Q_CANCELLED_TEACHER = 4;
    /** Request status: closed by the reveal. */
    const Q_CLOSED_REVEAL = 5;
    /** Request status: sign-off closed by the teacher with a grade. */
    const Q_CLOSED_MANUAL = 6;
    /** Request status: student marked absent by the teacher. */
    const Q_ABSENT = 7;

    /**
     * Turns a scale as typed ("2 ; 1 ; 0,5") into a list of points.
     *
     * @param string $scale
     * @return float[]|null null if the input is invalid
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
     * Formats a list of points for storage.
     *
     * @param float[] $values
     * @return string
     */
    public static function normalise_scale(array $values): string {
        return implode(';', array_map(fn($v) => rtrim(rtrim(sprintf('%.3F', $v), '0'), '.'), $values));
    }

    /**
     * Displays a number of points in the user's locale, without trailing zeros.
     *
     * @param float $points
     * @return string
     */
    public static function format_points(float $points): string {
        return format_float($points, 3, true, true);
    }

    /**
     * Scale of a checkpoint.
     *
     * @param \stdClass $checkpoint
     * @return float[]
     */
    public static function scale_of(\stdClass $checkpoint): array {
        return self::parse_scale($checkpoint->scale) ?? [0.0];
    }

    /**
     * Checkpoints of an activity, in order.
     *
     * @param int $visaid
     * @return \stdClass[]
     */
    public static function checkpoints(int $visaid): array {
        global $DB;
        return $DB->get_records('visa_checkpoint', ['visaid' => $visaid], 'sortorder ASC, id ASC');
    }

    /**
     * Maximum grade of the activity: sum of the first-attempt points.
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
     * Result of a student for a checkpoint (blank object if it does not exist).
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
     * Saves a result.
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
     * Is the sign-off finished (validated, no attempts left or closed by the teacher)?
     *
     * @param int $status result status
     * @return bool
     */
    public static function is_done(int $status): bool {
        return in_array($status, [self::R_VALIDATED, self::R_EXHAUSTED, self::R_CLOSED, self::R_ABSENT]);
    }

    /**
     * Can the sign-off be closed in bulk: neither finished nor pending in the queue?
     *
     * @param int $status result status
     * @return bool
     */
    public static function is_closable_in_bulk(int $status): bool {
        return in_array($status, [self::R_TODO, self::R_RETRY]);
    }

    /**
     * Is the answer key open for this student?
     *
     * @param \stdClass $checkpoint
     * @param \stdClass $result
     * @return bool
     */
    public static function is_unlocked(\stdClass $checkpoint, \stdClass $result): bool {
        return !empty($checkpoint->revealed) || self::is_done((int)$result->status);
    }

    /**
     * Pending request of a student in the activity, if there is one.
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
     * Queue, students who are furthest behind first.
     *
     * Order: position of the sign-off in the sequence (sign-off 1 comes before sign-off 2),
     * then urgent requests, then arrival order. Urgency therefore only ranks
     * requests for the same sign-off.
     *
     * @param int $visaid
     * @return \stdClass[] requests indexed by id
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
     * Sign-off request by the student.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid
     * @return string result code: ok, urgent, closed, revealed, done, already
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
            // One request at a time: the current request becomes urgent.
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
     * Fallback status of a result when its request disappears without a decision.
     *
     * @param \stdClass $result
     * @return int
     */
    protected static function idle_status(\stdClass $result): int {
        return $result->attemptsused > 0 ? self::R_RETRY : self::R_TODO;
    }

    /**
     * Closes a pending request without using an attempt.
     *
     * @param \stdClass $request
     * @param int $status final status of the request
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
     * Teacher decision for a student and a checkpoint.
     *
     * If there is a pending request, it is processed; otherwise a history
     * row is created (sign-off granted while walking around the class).
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid student
     * @param bool $validated true = validated, false = to be redone
     * @param string $comment
     * @param int $byuserid teacher
     * @return bool false if no decision was possible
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
     * Closes the sign-off of a student with a grade entered by the teacher.
     *
     * Used for a student who did not request the sign-off: the grade is awarded
     * (0 by default), the sign-off can no longer be requested and the answer key opens
     * for this student. A sign-off that is already closed can be closed again to
     * correct the grade. No attempt is used.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid student
     * @param float $points grade awarded, clamped between 0 and the first-attempt points
     * @param string $comment
     * @param int $byuserid teacher
     * @return bool false if the sign-off is already validated or has no attempts left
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
     * Marks a student absent for a sign-off.
     *
     * The sign-off is closed, the answer key opens for this student and the sign-off is left
     * out of the grade: neither points earned nor points available.
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid student
     * @param int $byuserid teacher
     * @return bool false if the sign-off is already validated or has no attempts left
     */
    public static function mark_absent(\stdClass $visa, \stdClass $checkpoint, int $userid, int $byuserid): bool {
        return self::close_by_teacher($visa, $checkpoint, $userid, self::R_ABSENT, self::Q_ABSENT, 0.0, '', $byuserid);
    }

    /**
     * Closes the sign-off of a student on the teacher's initiative (closing with a grade or absence).
     *
     * @param \stdClass $visa
     * @param \stdClass $checkpoint
     * @param int $userid student
     * @param int $rstatus final status of the result
     * @param int $qstatus status of the history row
     * @param float $points
     * @param string $comment
     * @param int $byuserid teacher
     * @return bool false if the sign-off is already validated or has no attempts left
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
     * Grade of a student for the activity, "Absent" sign-offs left out.
     *
     * Without absences, the grade is the sum of the points. With absences, it is
     * rescaled to the activity total: points earned / points available excluding
     * absent sign-offs x total. Absent for every sign-off: no grade.
     *
     * @param \stdClass[] $checkpoints checkpoints of the activity
     * @param \stdClass[] $results results of the student, indexed by checkpoint id
     * @return \stdClass points, max, possible, grade (null = no grade), adjusted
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
     * Grade of a student for the activity (see grade_summary).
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
     * Comment left by the teacher when closing manually, if there is one.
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
     * Reads a grade entered by hand ("1,5" or "1.5").
     *
     * @param string $raw
     * @return float|null null if the input is not a number greater than or equal to zero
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
     * Gives an attempt back to a student (fixes a data entry mistake).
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
     * Resets the sign-off of a student (the request history is kept).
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
     * Reveals (or locks again) the answer key of a checkpoint for the whole class.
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
     * Total points of a student in the activity.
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
     * Sends the grades to the gradebook.
     *
     * @param \stdClass $visa
     * @param int $userid 0 = all
     */
    public static function push_grades(\stdClass $visa, int $userid = 0): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/visa/lib.php');
        visa_update_grades($visa, $userid);
    }

    /**
     * Is a marker already used by another checkpoint of the course?
     *
     * @param int $courseid
     * @param string $code
     * @param int $exceptid checkpoint to ignore
     * @return bool
     */
    public static function code_taken(int $courseid, string $code, int $exceptid = 0): bool {
        global $DB;
        return $DB->record_exists_sql('SELECT 1 FROM {visa_checkpoint} c JOIN {visa} v ON v.id = c.visaid
                                        WHERE v.course = ? AND c.code = ? AND c.id <> ?', [$courseid, $code, $exceptid]);
    }

    /**
     * Suggests a free marker for a new checkpoint (v1, v2...).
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
     * Deletes a checkpoint and everything that depends on it.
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
        get_file_storage()->delete_area_files($context->id, 'mod_visa', 'answerkey', $checkpoint->id);
        get_file_storage()->delete_area_files($context->id, 'mod_visa', 'answerkeyfiles', $checkpoint->id);
        // Legacy copies kept by the upgrade to version 2026120207.
        get_file_storage()->delete_area_files($context->id, 'mod_visa', 'corrige', $checkpoint->id);
        get_file_storage()->delete_area_files($context->id, 'mod_visa', 'corrigefiles', $checkpoint->id);
        self::push_grades($visa);
    }

    /**
     * Swaps the position of a checkpoint with its neighbour.
     *
     * @param \stdClass $visa
     * @param int $checkpointid
     * @param int $direction -1 = move up, 1 = move down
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
