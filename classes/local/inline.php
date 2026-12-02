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
 * Affichage des visas dans le support de cours, a l'endroit du repere [[visa:code]].
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class inline {
    /** Forme autorisee d'un repere. */
    const CODE_PATTERN = '/^[a-z0-9_-]{1,40}$/';

    /**
     * Texte a ecrire dans le support pour un repere.
     *
     * @param string $code
     * @return string
     */
    public static function marker(string $code): string {
        return '[[visa:' . $code . ']]';
    }

    /**
     * Nettoie une liste de reperes recue du navigateur.
     *
     * @param string $raw reperes separes par des virgules
     * @return string[]
     */
    public static function clean_codes(string $raw): array {
        $codes = [];
        foreach (explode(',', \core_text::strtolower($raw)) as $code) {
            $code = trim($code);
            if (preg_match(self::CODE_PATTERN, $code)) {
                $codes[$code] = $code;
            }
        }
        return array_slice(array_values($codes), 0, 60);
    }

    /**
     * Retrouve les points de controle d'un cours a partir de leurs reperes.
     *
     * @param \stdClass $course
     * @param string[] $codes
     * @return array repere => [visa, cm, contexte, point de controle]
     */
    public static function find(\stdClass $course, array $codes): array {
        global $DB;
        if (!$codes) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($codes, SQL_PARAMS_NAMED);
        $params['course'] = $course->id;
        $checkpoints = $DB->get_records_sql("SELECT c.*
                                               FROM {visa_checkpoint} c
                                               JOIN {visa} v ON v.id = c.visaid
                                              WHERE v.course = :course AND c.code $insql
                                           ORDER BY c.id ASC", $params);
        $instances = get_fast_modinfo($course)->get_instances_of('visa');
        $visas = [];
        $found = [];
        foreach ($checkpoints as $checkpoint) {
            $cm = $instances[$checkpoint->visaid] ?? null;
            if (!$cm || isset($found[$checkpoint->code])) {
                continue;
            }
            if (!isset($visas[$checkpoint->visaid])) {
                $visas[$checkpoint->visaid] = $DB->get_record('visa', ['id' => $checkpoint->visaid], '*', MUST_EXIST);
            }
            $found[$checkpoint->code] = [
                $visas[$checkpoint->visaid], $cm, \context_module::instance($cm->id), $checkpoint,
            ];
        }
        return $found;
    }

    /**
     * Bloc affiche a l'enseignant a la place du repere.
     *
     * @param \stdClass $visa
     * @param \cm_info $cm
     * @param \context_module $context
     * @param \stdClass $checkpoint
     * @return string
     */
    protected static function teacher_block(
        \stdClass $visa,
        \cm_info $cm,
        \context_module $context,
        \stdClass $checkpoint
    ): string {
        global $DB;
        $pending = $DB->count_records('visa_request', ['visaid' => $visa->id, 'status' => manager::Q_PENDING]);
        $head = html_writer::tag('span', format_string($checkpoint->name), ['class' => 'h5 mb-0 me-2']);
        $head .= html_writer::span(get_string('teacherpreview', 'visa'), 'badge text-bg-secondary');
        if (!empty($checkpoint->revealed)) {
            $head .= ' ' . html_writer::span(get_string('revealedbadge', 'visa'), 'badge text-bg-dark');
        }
        $body = html_writer::div($head, 'd-flex flex-wrap align-items-center gap-1 mb-2');
        $body .= html_writer::div(
            get_string('scale', 'visa') . ' : ' . ui::scale_text($checkpoint),
            'small text-muted mb-2'
        );
        $queueurl = new moodle_url('/mod/visa/view.php', ['id' => $cm->id, 'tab' => 'queue']);
        $body .= html_writer::div(html_writer::link(
            $queueurl,
            get_string('queuecount', 'visa', $pending),
            ['class' => 'btn btn-sm ' . ($pending ? 'btn-warning' : 'btn-outline-secondary')]
        ), 'mb-2');
        $body .= html_writer::tag(
            'details',
            html_writer::tag('summary', get_string('corrige', 'visa')) .
            html_writer::div(ui::corrige_html($checkpoint, $context), 'mod-visa-corrige border-top pt-2 mt-2')
        );
        return html_writer::div(html_writer::div($body, 'card-body'), 'card mb-3 border-secondary');
    }

    /**
     * Blocs a afficher pour une liste de reperes.
     *
     * @param \stdClass $course
     * @param string[] $codes
     * @param int $userid
     * @return array repere => HTML
     */
    public static function blocks(\stdClass $course, array $codes, int $userid): array {
        $found = self::find($course, $codes);
        $coursecontext = \context_course::instance($course->id);
        $canedit = has_capability('moodle/course:manageactivities', $coursecontext, $userid);
        $blocks = [];
        foreach ($codes as $code) {
            $blocks[$code] = '';
            if (!isset($found[$code])) {
                if ($canedit) {
                    $blocks[$code] = html_writer::div(
                        get_string('markerunknown', 'visa', s($code)),
                        'alert alert-warning'
                    );
                }
                continue;
            }
            [$visa, $cm, $context, $checkpoint] = $found[$code];
            if (has_any_capability(['mod/visa:grant', 'mod/visa:manage'], $context, $userid)) {
                $blocks[$code] = self::teacher_block($visa, $cm, $context, $checkpoint);
            } else if ($cm->uservisible && has_capability('mod/visa:view', $context, $userid)) {
                $blocks[$code] = ui::student_block($visa, $cm, $context, $checkpoint, $userid);
            }
        }
        return $blocks;
    }

    /**
     * Script charge sur les pages du cours : remplace les reperes par les blocs,
     * envoie les demandes sans quitter la page et rafraichit l'affichage.
     *
     * @param int $courseid
     * @return string code JavaScript
     */
    public static function js(int $courseid): string {
        $url = json_encode((new moodle_url('/mod/visa/inline.php'))->out(false));
        $sesskey = json_encode(sesskey());
        return <<<JS
(function() {
    if (window.modVisaInline) {
        return;
    }
    window.modVisaInline = true;
    var endpoint = $url;
    var sesskey = $sesskey;
    var courseid = $courseid;
    var pattern = /\\[\\[visa:([a-z0-9_-]{1,40})\\]\\]/i;
    var skip = 'textarea, script, style, input, select, code.mod-visa-nomark, .mod-visa-nomark, ' +
        '.mod-visa-inline, [contenteditable="true"], .editor_atto, .tox';

    var names = '.courseindex, .drawer, .breadcrumb, nav, .activityname, .instancename, .activitytitle, h1, ' +
        '[data-for="cm_name"], .visually-hidden, .sr-only, .bulkselect, .dropdown-menu, .modal-header, .tooltip';

    var makeBlock = function(code) {
        var block = document.createElement('div');
        block.className = 'mod-visa-inline';
        block.setAttribute('data-visa-code', code.toLowerCase());
        block.innerHTML = '<div class="mod-visa-message"></div><div class="mod-visa-body"></div>';
        return block;
    };

    // Remplace chaque repere [[visa:code]] trouve dans le texte de la page par un bloc vide.
    var scan = function() {
        var root = document.body;
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        var nodes = [];
        var node;
        while ((node = walker.nextNode())) {
            if (node.nodeValue.indexOf('[[visa:') === -1 || !node.parentElement || node.parentElement.closest(skip)) {
                continue;
            }
            if (node.parentElement.closest(names)) {
                // Dans un menu ou un titre, le repere est simplement efface.
                node.nodeValue = node.nodeValue.replace(/\\[\\[visa:[a-z0-9_-]{1,40}\\]\\]/gi, '');
                continue;
            }
            nodes.push(node);
        }
        var created = 0;
        nodes.forEach(function(textnode) {
            var match;
            while (textnode && (match = pattern.exec(textnode.nodeValue))) {
                var after = textnode.splitText(match.index);
                after.nodeValue = after.nodeValue.substring(match[0].length);
                var block = makeBlock(match[1]);
                var parent = after.parentNode;
                var alone = parent.tagName === 'P' && parent.textContent.trim() === '' &&
                    !parent.querySelector('img, .mod-visa-inline');
                if (alone) {
                    parent.parentNode.replaceChild(block, parent);
                    textnode = null;
                } else {
                    parent.insertBefore(block, after);
                    textnode = after;
                }
                created++;
            }
        });
        return created;
    };

    var allBlocks = function() {
        return Array.prototype.slice.call(document.querySelectorAll('.mod-visa-inline[data-visa-code]'));
    };

    var render = function(data) {
        if (!data || !data.blocks) {
            return;
        }
        allBlocks().forEach(function(block) {
            var code = block.getAttribute('data-visa-code');
            var html = data.blocks[code];
            if (typeof html !== 'string') {
                return;
            }
            var body = block.querySelector('.mod-visa-body');
            if (body && block.getAttribute('data-visa-html') !== html) {
                body.innerHTML = html;
                block.setAttribute('data-visa-html', html);
            }
            if (data.message && data.message.code === code) {
                var box = block.querySelector('.mod-visa-message');
                box.innerHTML = '';
                var alert = document.createElement('div');
                alert.className = 'alert alert-' + data.message.type + ' py-2';
                alert.textContent = data.message.text;
                box.appendChild(alert);
                setTimeout(function() {
                    if (alert.parentNode) {
                        alert.parentNode.removeChild(alert);
                    }
                }, 8000);
            }
        });
    };

    var busy = false;
    var call = function(extra) {
        var blocks = allBlocks();
        if (!blocks.length || busy) {
            return;
        }
        var codes = [];
        blocks.forEach(function(block) {
            var code = block.getAttribute('data-visa-code');
            if (codes.indexOf(code) === -1) {
                codes.push(code);
            }
        });
        var form = new URLSearchParams();
        form.append('course', courseid);
        form.append('sesskey', sesskey);
        form.append('codes', codes.join(','));
        Object.keys(extra || {}).forEach(function(key) {
            form.append(key, extra[key]);
        });
        busy = true;
        fetch(endpoint, {method: 'POST', credentials: 'same-origin', body: form}).then(function(response) {
            return response.json();
        }).then(function(data) {
            busy = false;
            render(data);
        }).catch(function() {
            busy = false;
        });
    };

    // Les boutons du bloc agissent sans quitter la page.
    document.addEventListener('submit', function(event) {
        var form = event.target;
        if (!form || !form.closest || !form.closest('.mod-visa-inline')) {
            return;
        }
        var action = form.querySelector('input[name="action"]');
        var code = form.querySelector('input[name="code"]');
        if (!action || !code || ['request', 'cancel'].indexOf(action.value) === -1) {
            return;
        }
        event.preventDefault();
        call({action: action.value, code: code.value});
    });

    var refresh = function() {
        if (!document.hidden) {
            call();
        }
    };
    var timer = null;
    var rescan = function() {
        clearTimeout(timer);
        timer = setTimeout(function() {
            if (scan()) {
                call();
            }
        }, 300);
    };

    if (scan()) {
        call();
    }
    setInterval(refresh, 8000);
    document.addEventListener('visibilitychange', refresh);
    // Le contenu du cours peut etre recharge sans changer de page (mode edition).
    new MutationObserver(function(mutations) {
        for (var i = 0; i < mutations.length; i++) {
            var target = mutations[i].target;
            if (target.nodeType === 1 && target.closest('.mod-visa-inline')) {
                continue;
            }
            if (mutations[i].addedNodes.length) {
                rescan();
                return;
            }
        }
    }).observe(document.body, {childList: true, subtree: true});
})();
JS;
    }
}
