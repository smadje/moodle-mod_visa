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

use html_writer;
use moodle_url;

/**
 * Builds the screens of the module (student, queue, grid, configuration).
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ui {
    /** Orange used for absences: "Absent" badge and rescaled grade. */
    const ORANGE = '#d9480f';

    /**
     * Formatted activity grade, in orange if it is rescaled because of an absence.
     *
     * @param \stdClass $summary result of manager::grade_summary()
     * @return string
     */
    public static function grade_html(\stdClass $summary): string {
        $text = $summary->grade === null ? '—' : manager::format_points($summary->grade);
        if (!$summary->adjusted) {
            return html_writer::span($text, 'fw-bold');
        }
        return html_writer::span(
            $text,
            'fw-bold mod-visa-adjusted',
            ['style' => 'color: ' . self::ORANGE . ';', 'title' => get_string('gradeadjusted', 'visa')]
        );
    }

    /**
     * POST form to action.php.
     *
     * @param \cm_info|\stdClass $cm
     * @param string $action
     * @param array $hidden additional hidden fields
     * @param string $inner content (buttons, fields)
     * @param string $tab return tab
     * @param string $class CSS classes of the form
     * @return string
     */
    public static function form(
        \cm_info|\stdClass $cm,
        string $action,
        array $hidden,
        string $inner,
        string $tab = '',
        string $class = 'd-inline'
    ): string {
        $fields = ['id' => $cm->id, 'sesskey' => sesskey(), 'action' => $action, 'tab' => $tab] + $hidden;
        $html = '';
        foreach ($fields as $name => $value) {
            $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
        }
        return html_writer::tag('form', $html . $inner, [
            'method' => 'post',
            'action' => (new moodle_url('/mod/visa/action.php'))->out(false),
            'class' => $class,
        ]);
    }

    /**
     * Form button.
     *
     * @param string $label
     * @param string $class
     * @param array $attrs
     * @return string
     */
    public static function button(string $label, string $class = 'btn btn-primary', array $attrs = []): string {
        return html_writer::tag('button', $label, ['type' => 'submit', 'class' => $class] + $attrs);
    }

    /**
     * Label and colour of a result status.
     *
     * @param int $status
     * @return array [label, Bootstrap class]
     */
    public static function status_info(int $status): array {
        return match ($status) {
            manager::R_PENDING => [get_string('statuspending', 'visa'), 'text-bg-warning'],
            manager::R_RETRY => [get_string('statusretry', 'visa'), 'text-bg-info'],
            manager::R_VALIDATED => [get_string('statusvalidated', 'visa'), 'text-bg-success'],
            manager::R_EXHAUSTED => [get_string('statusexhausted', 'visa'), 'text-bg-danger'],
            manager::R_CLOSED => [get_string('statusclosed', 'visa'), 'text-bg-primary'],
            manager::R_ABSENT => [get_string('statusabsent', 'visa'), 'mod-visa-absent'],
            default => [get_string('statustodo', 'visa'), 'text-bg-secondary'],
        };
    }

    /**
     * Status badge.
     *
     * @param int $status
     * @return string
     */
    public static function badge(int $status): string {
        [$label, $class] = self::status_info($status);
        $attrs = $status === manager::R_ABSENT ? ['style' => 'background-color: ' . self::ORANGE . '; color: #fff;'] : [];
        return html_writer::span($label, 'badge ' . $class, $attrs);
    }

    /**
     * Scale in plain text: "Attempt 1: 2 · Attempt 2: 1".
     *
     * @param \stdClass $checkpoint
     * @return string
     */
    public static function scale_text(\stdClass $checkpoint): string {
        $parts = [];
        foreach (manager::scale_of($checkpoint) as $index => $points) {
            $parts[] = get_string(
                'attemptpoints',
                'visa',
                ['n' => $index + 1, 'points' => manager::format_points($points)]
            );
        }
        return implode(' · ', $parts);
    }

    /**
     * Formatted answer key of a checkpoint.
     *
     * @param \stdClass $checkpoint
     * @param \context_module $context
     * @return string
     */
    public static function answerkey_html(\stdClass $checkpoint, \context_module $context): string {
        $files = self::answerkey_files($checkpoint, $context);
        $hastext = trim((string)$checkpoint->answerkey) !== '';
        if (!$hastext && !$files) {
            return html_writer::div(get_string('noanswerkey', 'visa'), 'text-muted');
        }
        $html = '';
        if ($hastext) {
            $text = file_rewrite_pluginfile_urls(
                $checkpoint->answerkey,
                'pluginfile.php',
                $context->id,
                'mod_visa',
                'answerkey',
                $checkpoint->id
            );
            $html .= format_text($text, $checkpoint->answerkeyformat, ['context' => $context, 'noclean' => true]);
        }
        if ($files) {
            $items = '';
            foreach ($files as $file) {
                $url = moodle_url::make_pluginfile_url(
                    $context->id,
                    'mod_visa',
                    'answerkeyfiles',
                    $checkpoint->id,
                    $file->get_filepath(),
                    $file->get_filename(),
                    true
                );
                $items .= html_writer::tag('li', html_writer::link($url, s($file->get_filename())) . ' ' .
                    html_writer::span('(' . display_size($file->get_filesize()) . ')', 'small text-muted'));
            }
            $html .= html_writer::div(
                html_writer::div(get_string('answerkeyfiles', 'visa'), 'fw-bold small') .
                html_writer::tag('ul', $items, ['class' => 'mb-0']),
                'mod-visa-answerkeyfiles' . ($hastext ? ' mt-2' : '')
            );
        }
        return $html;
    }

    /**
     * Answer key attachments of a checkpoint, in alphabetical order.
     *
     * @param \stdClass $checkpoint
     * @param \context_module $context
     * @return \stored_file[]
     */
    public static function answerkey_files(\stdClass $checkpoint, \context_module $context): array {
        return array_values(get_file_storage()->get_area_files(
            $context->id,
            'mod_visa',
            'answerkeyfiles',
            $checkpoint->id,
            'filepath, filename',
            false
        ));
    }

    /**
     * Student screen: the list of their sign-offs.
     *
     * @param \stdClass $visa
     * @param \cm_info|\stdClass $cm
     * @param \context_module $context
     * @param int $userid
     * @return string
     */
    public static function student_view(\stdClass $visa, \cm_info|\stdClass $cm, \context_module $context, int $userid): string {
        global $DB;
        $checkpoints = manager::checkpoints($visa->id);
        if (!$checkpoints) {
            return html_writer::div(get_string('nocheckpoints', 'visa'), 'alert alert-info');
        }
        $html = '';
        if (empty($visa->requestsopen)) {
            $html .= html_writer::div(get_string('requestsclosed', 'visa'), 'alert alert-warning');
        }
        $summary = manager::user_grade($visa->id, $userid);
        if ($summary->adjusted) {
            $line = get_string('yourtotaladjusted', 'visa', [
                'grade' => self::grade_html($summary),
                'max' => manager::format_points($summary->max),
            ]);
            $line .= html_writer::div(
                get_string('yourtotaladjustedinfo', 'visa'),
                'small fw-normal',
                ['style' => 'color: ' . self::ORANGE . ';']
            );
            $html .= html_writer::div($line, 'fw-bold mb-3');
        } else {
            $html .= html_writer::div(get_string('yourtotal', 'visa', [
                'points' => manager::format_points($summary->points),
                'max' => manager::format_points($summary->max),
            ]), 'fw-bold mb-3');
        }

        foreach ($checkpoints as $checkpoint) {
            $html .= self::student_block($visa, $cm, $context, $checkpoint, $userid);
        }
        return $html;
    }

    /**
     * Sign-off block for the student: status, request button, answer key if it is open.
     *
     * Used both in the activity and in the course material ([[visa:code]] marker).
     *
     * @param \stdClass $visa
     * @param \cm_info|\stdClass $cm
     * @param \context_module $context
     * @param \stdClass $checkpoint
     * @param int $userid
     * @return string
     */
    public static function student_block(
        \stdClass $visa,
        \cm_info|\stdClass $cm,
        \context_module $context,
        \stdClass $checkpoint,
        int $userid
    ): string {
        global $DB;
        $canrequest = has_capability('mod/visa:request', $context, $userid);
        $result = manager::result($checkpoint, $userid);
        $status = (int)$result->status;
        $scale = manager::scale_of($checkpoint);
        $unlocked = manager::is_unlocked($checkpoint, $result);

        $head = html_writer::tag('h3', format_string($checkpoint->name), ['class' => 'h5 mb-0 me-2']);
        $head .= self::badge($status);
        if (!empty($checkpoint->revealed) && !manager::is_done($status)) {
            $head .= ' ' . html_writer::span(get_string('revealedbadge', 'visa'), 'badge text-bg-dark');
        }
        $body = html_writer::div($head, 'd-flex flex-wrap align-items-center gap-1 mb-2');

        if (trim((string)$checkpoint->expected) !== '') {
            $body .= html_writer::div(
                html_writer::tag('strong', get_string('labelcolon', 'visa', get_string('expected', 'visa')) . ' ') .
                format_text($checkpoint->expected, FORMAT_PLAIN, ['context' => $context]),
                'mb-2'
            );
        }
        $body .= html_writer::div(
            get_string('labelcolon', 'visa', get_string('scale', 'visa')) . ' ' . self::scale_text($checkpoint),
            'small text-muted mb-2'
        );

        if ($status === manager::R_VALIDATED) {
            $body .= html_writer::div(get_string('validatedinfo', 'visa', [
                'points' => manager::format_points((float)$result->points),
                'attempt' => $result->attemptsused,
            ]), 'mb-2');
        } else if ($status === manager::R_EXHAUSTED) {
            $body .= html_writer::div(get_string('exhaustedinfo', 'visa'), 'mb-2');
        } else if ($status === manager::R_ABSENT) {
            $body .= html_writer::div(get_string('absentinfo', 'visa'), 'mb-2');
        } else if ($status === manager::R_CLOSED) {
            $body .= html_writer::div(get_string(
                'closedinfo',
                'visa',
                manager::format_points((float)$result->points)
            ), 'mb-2');
            $closing = manager::closing_comment($checkpoint, $userid);
            if ($closing !== '') {
                $body .= html_writer::div(
                    html_writer::tag('strong', get_string('labelcolon', 'visa', get_string('teachercomment', 'visa')) . ' ') .
                    format_text($closing, FORMAT_PLAIN, ['context' => $context]),
                    'alert alert-info py-2 mb-2'
                );
            }
        } else if ($status === manager::R_PENDING) {
            $pending = $DB->get_record('visa_request', ['checkpointid' => $checkpoint->id,
                'userid' => $userid, 'status' => manager::Q_PENDING]);
            $queueids = array_keys(manager::queue($visa->id));
            $position = $pending ? array_search($pending->id, $queueids) + 1 : 1;
            $body .= html_writer::div(get_string('pendinginfo', 'visa', $position), 'mb-2');
            if ($pending && $pending->urgent) {
                $body .= html_writer::div(get_string('urgentinfo', 'visa'), 'mb-2 text-danger');
            }
            if ($canrequest) {
                $body .= self::form(
                    $cm,
                    'cancel',
                    ['cp' => $checkpoint->id, 'code' => (string)$checkpoint->code],
                    self::button(get_string('cancelrequest', 'visa'), 'btn btn-outline-secondary btn-sm')
                );
            }
        } else {
            $left = count($scale) - $result->attemptsused;
            if ($status === manager::R_RETRY) {
                $last = $DB->get_records('visa_request', ['checkpointid' => $checkpoint->id,
                    'userid' => $userid, 'status' => manager::Q_RETRY], 'timedecided DESC, id DESC', '*', 0, 1);
                $last = reset($last);
                if ($last && trim((string)$last->comment) !== '') {
                    $body .= html_writer::div(
                        html_writer::tag('strong', get_string('labelcolon', 'visa', get_string('teachercomment', 'visa')) . ' ') .
                        format_text($last->comment, FORMAT_PLAIN, ['context' => $context]),
                        'alert alert-info py-2 mb-2'
                    );
                }
            }
            if (empty($checkpoint->revealed)) {
                $body .= html_writer::div(get_string('attemptsleft', 'visa', $left), 'small mb-2');
                if ($canrequest && !empty($visa->requestsopen)) {
                    $body .= self::form(
                        $cm,
                        'request',
                        ['cp' => $checkpoint->id, 'code' => (string)$checkpoint->code],
                        self::button(get_string('requestvisa', 'visa'))
                    );
                }
            }
        }

        if ($unlocked) {
            $body .= html_writer::tag('h4', get_string('answerkey', 'visa'), ['class' => 'h6 mt-3']);
            $body .= html_writer::div(self::answerkey_html($checkpoint, $context), 'mod-visa-answerkey border-top pt-2');
        } else {
            $body .= html_writer::div(get_string('answerkeylocked', 'visa'), 'small text-muted mt-2');
        }
        return html_writer::div(html_writer::div($body, 'card-body'), 'card mb-3');
    }

    /**
     * Teacher queue.
     *
     * @param \stdClass $visa
     * @param \cm_info|\stdClass $cm
     * @param \context_module $context
     * @return string
     */
    public static function queue_view(\stdClass $visa, \cm_info|\stdClass $cm, \context_module $context): string {
        global $DB;
        $queue = manager::queue($visa->id);
        $checkpoints = manager::checkpoints($visa->id);
        $html = html_writer::div(get_string('queuecount', 'visa', count($queue)), 'fw-bold mb-3');
        if (!$queue) {
            return $html . html_writer::div(get_string('queueempty', 'visa'), 'alert alert-success');
        }
        $userids = array_unique(array_map(fn($r) => $r->userid, $queue));
        $users = $DB->get_records_list('user', 'id', $userids);
        foreach ($queue as $request) {
            $checkpoint = $checkpoints[$request->checkpointid] ?? null;
            $user = $users[$request->userid] ?? null;
            if (!$checkpoint || !$user) {
                continue;
            }
            $scale = manager::scale_of($checkpoint);
            $attempt = min((int)$request->attempt, count($scale));
            $minutes = (int)floor((time() - $request->timecreated) / 60);

            $head = html_writer::tag('span', fullname($user), ['class' => 'h5 mb-0 me-2']);
            if ($request->urgent) {
                $head .= html_writer::span(get_string('urgent', 'visa'), 'badge text-bg-danger me-1');
            }
            $head .= html_writer::span(format_string($checkpoint->name), 'badge text-bg-primary');
            $body = html_writer::div($head, 'd-flex flex-wrap align-items-center gap-1 mb-2');
            $body .= html_writer::div(get_string('queueline', 'visa', [
                'attempt' => $attempt,
                'max' => count($scale),
                'points' => manager::format_points($scale[$attempt - 1]),
                'minutes' => $minutes,
            ]), 'small text-muted mb-2');
            if (trim((string)$checkpoint->memo) !== '') {
                $body .= html_writer::tag(
                    'details',
                    html_writer::tag('summary', get_string('memo', 'visa')) .
                    html_writer::div(format_text($checkpoint->memo, FORMAT_PLAIN, ['context' => $context]), 'mt-1'),
                    ['class' => 'mb-2', 'open' => 'open']
                );
            }
            $inner = html_writer::tag('textarea', '', [
                'name' => 'comment', 'rows' => 2, 'class' => 'form-control mb-2',
                'placeholder' => get_string('commentplaceholder', 'visa'),
                'aria-label' => get_string('teachercomment', 'visa'),
            ]);
            $inner .= html_writer::div(
                self::button(
                    get_string('validate', 'visa'),
                    'btn btn-success btn-lg',
                    ['name' => 'decision', 'value' => 'validate']
                ) .
                self::button(
                    get_string('retry', 'visa'),
                    'btn btn-warning btn-lg',
                    ['name' => 'decision', 'value' => 'retry']
                ) .
                self::button(
                    get_string('cancelrequestteacher', 'visa'),
                    'btn btn-outline-secondary',
                    ['name' => 'decision', 'value' => 'cancel']
                ),
                'd-flex flex-wrap gap-2'
            );
            $body .= self::form($cm, 'decide', ['request' => $request->id], $inner, 'queue', '');
            $cardclass = 'card mb-3' . ($request->urgent ? ' border-danger border-2' : '');
            $html .= html_writer::div(html_writer::div($body, 'card-body'), $cardclass);
        }
        return $html;
    }

    /**
     * Tracking grid: students in rows, sign-offs in columns.
     *
     * @param \stdClass $visa
     * @param \cm_info|\stdClass $cm
     * @param \context_module $context
     * @return string
     */
    public static function grid_view(\stdClass $visa, \cm_info|\stdClass $cm, \context_module $context): string {
        global $DB;
        $checkpoints = manager::checkpoints($visa->id);
        if (!$checkpoints) {
            return html_writer::div(get_string('nocheckpointsteacher', 'visa'), 'alert alert-info');
        }
        $users = get_enrolled_users(
            $context,
            'mod/visa:request',
            0,
            'u.*',
            'u.lastname ASC, u.firstname ASC',
            0,
            0,
            true
        );
        $results = [];
        foreach ($DB->get_records('visa_result', ['visaid' => $visa->id]) as $result) {
            $results[$result->userid][$result->checkpointid] = $result;
        }
        $max = manager::max_grade($visa->id);
        $cangrant = has_capability('mod/visa:grant', $context);

        $table = new \html_table();
        $table->attributes['class'] = 'table table-bordered table-sm mod-visa-grid';
        $table->head = [get_string('student', 'visa')];
        foreach ($checkpoints as $checkpoint) {
            $cell = html_writer::div(format_string($checkpoint->name), 'fw-bold');
            $cell .= html_writer::div(implode(' / ', array_map(
                [manager::class, 'format_points'],
                manager::scale_of($checkpoint)
            )), 'small fw-normal text-muted');
            if (!empty($checkpoint->revealed)) {
                $cell .= html_writer::div(html_writer::span(get_string('revealedbadge', 'visa'), 'badge text-bg-dark'));
            }
            $open = 0;
            foreach ($users as $user) {
                $current = $results[$user->id][$checkpoint->id] ?? null;
                if (manager::is_closable_in_bulk($current ? (int)$current->status : manager::R_TODO)) {
                    $open++;
                }
            }
            if ($open > 0 && $cangrant) {
                $closeurl = new moodle_url('/mod/visa/closegroup.php', ['id' => $cm->id, 'cp' => $checkpoint->id]);
                $cell .= html_writer::div(html_writer::link(
                    $closeurl,
                    get_string('closegroup', 'visa', $open),
                    ['class' => 'btn btn-outline-primary btn-sm fw-normal mt-1']
                ));
            }
            $table->head[] = $cell;
        }
        $table->head[] = get_string('total', 'visa') . ' / ' . manager::format_points($max);

        foreach ($users as $user) {
            $row = [fullname($user)];
            foreach ($checkpoints as $checkpoint) {
                $result = $results[$user->id][$checkpoint->id] ?? null;
                $status = $result ? (int)$result->status : manager::R_TODO;
                $label = self::badge($status);
                if ($result && manager::is_done($status) && $status !== manager::R_ABSENT) {
                    $label .= ' ' . html_writer::span(manager::format_points((float)$result->points), 'fw-bold');
                }
                if ($result && $result->attemptsused > 0) {
                    $label .= html_writer::div(
                        get_string('attemptsused', 'visa', $result->attemptsused),
                        'small text-muted'
                    );
                }
                $url = new moodle_url(
                    '/mod/visa/cell.php',
                    ['id' => $cm->id, 'cp' => $checkpoint->id, 'user' => $user->id]
                );
                $link = html_writer::link($url, $label, ['class' => 'd-block text-decoration-none text-reset']);
                if ($cangrant && manager::is_closable_in_bulk($status)) {
                    // Closing without sign-off directly in the cell: grade (0 by default) and button.
                    $maxpoints = manager::format_points(manager::scale_of($checkpoint)[0]);
                    $inner = html_writer::empty_tag('input', [
                        'type' => 'text', 'inputmode' => 'decimal', 'name' => 'points', 'value' => '0',
                        'class' => 'form-control form-control-sm mod-visa-quickpoints', 'style' => 'width: 3.5rem;',
                        'title' => get_string('closepoints', 'visa', $maxpoints),
                        'aria-label' => get_string('closepoints', 'visa', $maxpoints) . ' — ' . fullname($user),
                    ]);
                    $inner .= self::button(
                        get_string('closequick', 'visa'),
                        'btn btn-outline-primary btn-sm',
                        ['title' => get_string('closebutton', 'visa')]
                    );
                    $inner .= self::button(get_string('absentquick', 'visa'), 'btn btn-outline-secondary btn-sm', [
                        'name' => 'absent', 'value' => 1, 'title' => get_string('absenthelp', 'visa'),
                        'style' => 'color: ' . self::ORANGE . '; border-color: ' . self::ORANGE . ';',
                    ]);
                    $quick = self::form(
                        $cm,
                        'close',
                        ['cp' => $checkpoint->id, 'user' => $user->id],
                        $inner,
                        'grid',
                        'd-flex flex-nowrap align-items-center gap-1'
                    );
                    $link = html_writer::div(
                        html_writer::div($link, 'flex-grow-1') . $quick,
                        'd-flex flex-wrap align-items-start justify-content-between gap-2'
                    );
                }
                $row[] = $link;
            }
            $row[] = self::grade_html(manager::grade_summary($checkpoints, $results[$user->id] ?? []));
            $tablerow = new \html_table_row($row);
            $tablerow->id = 'mod-visa-u' . $user->id;
            $table->data[] = $tablerow;
        }
        $html = '';
        if (!$users) {
            $html .= html_writer::div(get_string('nostudents', 'visa'), 'alert alert-info');
        }
        $html .= html_writer::div(html_writer::table($table), 'table-responsive');
        return $html;
    }

    /**
     * Teacher action bar (open/close requests, reveal).
     *
     * @param \stdClass $visa
     * @param \cm_info|\stdClass $cm
     * @param string $tab
     * @return string
     */
    public static function teacher_toolbar(\stdClass $visa, \cm_info|\stdClass $cm, string $tab): string {
        $checkpoints = manager::checkpoints($visa->id);
        $html = '';
        if (!empty($visa->requestsopen)) {
            $html .= html_writer::span(get_string('requestsopenyes', 'visa'), 'badge text-bg-success align-self-center');
            $html .= self::form(
                $cm,
                'toggleopen',
                [],
                self::button(get_string('closerequests', 'visa'), 'btn btn-outline-secondary btn-sm'),
                $tab
            );
        } else {
            $html .= html_writer::span(get_string('requestsopenno', 'visa'), 'badge text-bg-secondary align-self-center');
            $html .= self::form(
                $cm,
                'toggleopen',
                [],
                self::button(get_string('openrequests', 'visa'), 'btn btn-outline-secondary btn-sm'),
                $tab
            );
        }
        if ($checkpoints) {
            $allrevealed = !array_filter($checkpoints, fn($c) => empty($c->revealed));
            $html .= self::form(
                $cm,
                $allrevealed ? 'unreveal' : 'reveal',
                ['cp' => 0],
                self::button(
                    get_string($allrevealed ? 'unrevealall' : 'revealall', 'visa'),
                    'btn btn-outline-dark btn-sm'
                ),
                $tab
            );
        }
        return html_writer::div($html, 'd-flex flex-wrap gap-2 mb-3');
    }

    /**
     * Configuration tab: list of checkpoints.
     *
     * @param \stdClass $visa
     * @param \cm_info|\stdClass $cm
     * @param \context_module $context
     * @return string
     */
    public static function checkpoints_view(\stdClass $visa, \cm_info|\stdClass $cm, \context_module $context): string {
        $checkpoints = manager::checkpoints($visa->id);
        $addurl = new moodle_url('/mod/visa/checkpoint.php', ['id' => $cm->id]);
        $html = html_writer::div(
            html_writer::link($addurl, get_string('addcheckpoint', 'visa'), ['class' => 'btn btn-primary']),
            'mb-3'
        );
        $html .= html_writer::div(get_string('markerinfo', 'visa'), 'alert alert-info mod-visa-nomark');
        if (!$checkpoints) {
            return $html . html_writer::div(get_string('nocheckpointsteacher', 'visa'), 'alert alert-info');
        }
        $table = new \html_table();
        $table->attributes['class'] = 'table table-sm';
        $table->head = [
            get_string('checkpointname', 'visa'), get_string('marker', 'visa'), get_string('scale', 'visa'),
            get_string('answerkey', 'visa'), get_string('actions'),
        ];
        $count = count($checkpoints);
        $index = 0;
        foreach ($checkpoints as $checkpoint) {
            $editurl = new moodle_url('/mod/visa/checkpoint.php', ['id' => $cm->id, 'cp' => $checkpoint->id]);
            $actions = html_writer::link($editurl, get_string('edit'), ['class' => 'btn btn-outline-primary btn-sm']);
            if ($index > 0) {
                $actions .= self::form(
                    $cm,
                    'moveup',
                    ['cp' => $checkpoint->id],
                    self::button(
                        '↑',
                        'btn btn-outline-secondary btn-sm',
                        ['title' => get_string('moveup'), 'aria-label' => get_string('moveup')]
                    ),
                    'checkpoints'
                );
            }
            if ($index < $count - 1) {
                $actions .= self::form(
                    $cm,
                    'movedown',
                    ['cp' => $checkpoint->id],
                    self::button(
                        '↓',
                        'btn btn-outline-secondary btn-sm',
                        ['title' => get_string('movedown'), 'aria-label' => get_string('movedown')]
                    ),
                    'checkpoints'
                );
            }
            $actions .= self::form(
                $cm,
                empty($checkpoint->revealed) ? 'reveal' : 'unreveal',
                ['cp' => $checkpoint->id],
                self::button(
                    get_string(empty($checkpoint->revealed) ? 'reveal' : 'unreveal', 'visa'),
                    'btn btn-outline-dark btn-sm'
                ),
                'checkpoints'
            );
            $actions .= self::form(
                $cm,
                'deletecp',
                ['cp' => $checkpoint->id],
                self::button(get_string('delete'), 'btn btn-outline-danger btn-sm'),
                'checkpoints'
            );
            $filecount = count(self::answerkey_files($checkpoint, $context));
            $hasanswerkey = trim((string)$checkpoint->answerkey) !== '' || $filecount > 0;
            $table->data[] = [
                format_string($checkpoint->name),
                html_writer::tag('code', s(inline::marker((string)$checkpoint->code)), ['class' => 'mod-visa-nomark']),
                self::scale_text($checkpoint),
                ($hasanswerkey ? get_string('yes') : html_writer::span(get_string('no'), 'text-danger')) .
                    ($filecount ? html_writer::div(get_string('answerkeyfilescount', 'visa', $filecount), 'small text-muted') : ''),
                html_writer::div($actions, 'd-flex flex-wrap gap-1'),
            ];
            $index++;
        }
        return $html . html_writer::div(html_writer::table($table), 'table-responsive');
    }

    /**
     * Auto-refresh script for a region.
     *
     * @param \cm_info|\stdClass $cm
     * @param string $what mine, queue or grid
     * @return string JavaScript code
     */
    public static function poll_js(\cm_info|\stdClass $cm, string $what): string {
        $url = (new moodle_url('/mod/visa/poll.php', ['id' => $cm->id, 'what' => $what, 'sesskey' => sesskey()]))->out(false);
        $url = json_encode($url);
        return <<<JS
(function() {
    var region = document.getElementById('mod-visa-live');
    if (!region) {
        return;
    }
    var hash = region.getAttribute('data-hash');
    var tick = function() {
        if (document.hidden) {
            return;
        }
        fetch($url, {credentials: 'same-origin'}).then(function(response) {
            return response.json();
        }).then(function(data) {
            if (!data || !data.hash || data.hash === hash) {
                return;
            }
            var busy = false;
            region.querySelectorAll('textarea, input[type="text"]').forEach(function(area) {
                if (area.value.trim() !== area.defaultValue.trim() || area === document.activeElement) {
                    busy = true;
                }
            });
            if (busy) {
                return;
            }
            region.innerHTML = data.html;
            hash = data.hash;
        }).catch(function() {
            return;
        });
    };
    setInterval(tick, 8000);
    document.addEventListener('visibilitychange', tick);
})();
JS;
    }

    /**
     * Region refreshed automatically.
     *
     * @param string $html
     * @return string
     */
    public static function live_region(string $html): string {
        return html_writer::div($html, '', ['id' => 'mod-visa-live', 'data-hash' => sha1($html)]);
    }
}
