<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Chaines de langue du module mod_visa (en).
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addcheckpoint'] = 'Add a checkpoint';
$string['alreadydecided'] = 'This request has already been handled.';
$string['attempt'] = 'Attempt';
$string['attemptgivenback'] = 'One attempt has been given back.';
$string['attemptpoints'] = 'Attempt {$a->n}: {$a->points}';
$string['attemptsleft'] = 'Attempts left: {$a}';
$string['attemptsused'] = '{$a} attempt(s) used';
$string['attemptsusedof'] = 'Attempts used: {$a->used} / {$a->max}';
$string['backtogrid'] = 'Back to the grid';
$string['cancelrequest'] = 'Cancel my request';
$string['cancelrequestteacher'] = 'Cancel the request';
$string['checkpointdeleted'] = 'Checkpoint deleted.';
$string['checkpointname'] = 'Title';
$string['checkpointname_help'] = 'For example "Sign-off exercise 4".';
$string['checkpointsaved'] = 'Checkpoint saved.';
$string['checkpointsinfo'] = 'Checkpoints (title, scale, answer key) are set inside the activity, in the "Checkpoints" tab.';
$string['closerequests'] = 'Close requests';
$string['code'] = 'Marker';
$string['code_help'] = 'Short name of the sign-off (letters, digits, dashes), for example "ex4". To show the button of this sign-off in the course material, write [[visa:ex4]] where you want it in a "Text and media area", under the exercise.';
$string['codetaken'] = 'This marker is already used by another sign-off in this course.';
$string['commentplaceholder'] = 'Comment (optional)';
$string['confirmdeletecp'] = 'Delete checkpoint "{$a}"? Its requests, results and answer key will be permanently deleted.';
$string['confirmreset'] = 'Reset this sign-off for this student? Attempts and points for this sign-off will be cleared; the request history is kept.';
$string['confirmreveal'] = 'Reveal the answer key of "{$a}" to the whole class? Pending requests on this sign-off will be closed without using an attempt, and sign-offs not validated will stay at 0.';
$string['confirmrevealall'] = 'Reveal all answer keys to the whole class? Pending requests will be closed without using an attempt, and sign-offs not validated will stay at 0.';
$string['corrige'] = 'Answer key';
$string['corrige_help'] = 'Answer key of the exercise. It is only sent to the student once the sign-off is validated, attempts have run out, or the key has been revealed to the class.';
$string['corrigelocked'] = 'Answer key locked: it will open once your sign-off has been handled.';
$string['decidedat'] = 'Handled on';
$string['decidedby'] = 'By';
$string['decision'] = 'Decision';
$string['decisionretry'] = 'Sent back: one attempt used.';
$string['decisionvalidated'] = 'Sign-off validated.';
$string['editcheckpoint'] = 'Edit checkpoint';
$string['exhaustedinfo'] = 'No attempts left: 0 points for this sign-off. The answer key is open so you can move on.';
$string['expected'] = 'What is expected';
$string['expected_help'] = 'What the student must be able to present to get the sign-off. Visible to the student.';
$string['giveback'] = 'Give back one attempt';
$string['history'] = 'History';
$string['marker'] = 'Marker to write in the course material';
$string['markerinfo'] = 'To show a sign-off in the course material, write its marker where you want it in a "Text and media area", under the exercise. The request button, the status and the answer key will show there, without the student leaving the course page.';
$string['markerunknown'] = 'Unknown sign-off marker: "{$a}". Check the marker in the "Checkpoints" tab of the Visas activity. (Only teachers see this message.)';
$string['memo'] = 'Teacher memo';
$string['memo_help'] = 'Questions to ask and points to check. Shown in the queue, never visible to the student.';
$string['modulename'] = 'Visas';
$string['modulename_help'] = 'The Visas activity tracks oral sign-offs at the checkpoints of a lesson sequence: the student requests a sign-off, the teacher handles it from a queue, and the answer key of the exercise only opens once the sign-off has been handled.';
$string['modulenameplural'] = 'Visas';
$string['nocheckpoints'] = 'No sign-off has been defined yet.';
$string['nocheckpointsteacher'] = 'No checkpoint yet. Add them in the "Checkpoints" tab.';
$string['nocorrige'] = 'No answer key has been provided for this sign-off.';
$string['nohistory'] = 'No request for this sign-off.';
$string['nostudents'] = 'No student enrolled in this course.';
$string['openrequests'] = 'Open requests';
$string['pendinginfo'] = 'Request sent. Position in the queue: {$a}. Carry on with the next exercises meanwhile.';
$string['pluginadministration'] = 'Visas administration';
$string['pluginname'] = 'Visas';
$string['pointsobtained'] = 'Points: {$a}';
$string['privacy:metadata:visa_request'] = 'Sign-off requests made by students and decisions made by teachers.';
$string['privacy:metadata:visa_request:attempt'] = 'The attempt number.';
$string['privacy:metadata:visa_request:comment'] = 'The teacher comment.';
$string['privacy:metadata:visa_request:decidedby'] = 'The user who made the decision.';
$string['privacy:metadata:visa_request:status'] = 'The status of the request.';
$string['privacy:metadata:visa_request:timecreated'] = 'When the request was made.';
$string['privacy:metadata:visa_request:timedecided'] = 'When the decision was made.';
$string['privacy:metadata:visa_request:userid'] = 'The student who requested the sign-off.';
$string['privacy:metadata:visa_result'] = 'Current state of each student for each sign-off.';
$string['privacy:metadata:visa_result:attemptsused'] = 'The number of attempts used.';
$string['privacy:metadata:visa_result:points'] = 'The points obtained.';
$string['privacy:metadata:visa_result:status'] = 'The status of the sign-off.';
$string['privacy:metadata:visa_result:userid'] = 'The student concerned.';
$string['qstatus0'] = 'Pending';
$string['qstatus1'] = 'Validated';
$string['qstatus2'] = 'To redo';
$string['qstatus3'] = 'Cancelled by the student';
$string['qstatus4'] = 'Cancelled by the teacher';
$string['qstatus5'] = 'Closed by the reveal';
$string['queuecount'] = 'Pending requests: {$a}';
$string['queueempty'] = 'No pending request.';
$string['queueline'] = 'Attempt {$a->attempt} / {$a->max} · {$a->points} point(s) at stake · waiting for {$a->minutes} min';
$string['request_already'] = 'Your request is already in the queue.';
$string['request_closed'] = 'Sign-off requests are closed.';
$string['request_done'] = 'This sign-off has already been handled.';
$string['request_ok'] = 'Sign-off request sent.';
$string['request_revealed'] = 'The answer key of this sign-off has been revealed: it can no longer be requested.';
$string['request_urgent'] = 'One request at a time: your current request is now flagged as urgent.';
$string['requestcancelled'] = 'Request cancelled, no attempt used.';
$string['requestedat'] = 'Requested on';
$string['requestsclosed'] = 'Sign-off requests are currently closed.';
$string['requestsopen'] = 'Sign-off requests open';
$string['requestsopen_help'] = 'When unticked, students can see their sign-offs but cannot request new ones. Can also be toggled from the queue.';
$string['requestsopenno'] = 'Requests closed';
$string['requestsopenyes'] = 'Requests open';
$string['requestvisa'] = 'Request the sign-off';
$string['resetresult'] = 'Reset this sign-off';
$string['resetvisa'] = 'Delete all sign-off requests and results';
$string['resultreset'] = 'Sign-off reset.';
$string['retry'] = 'To redo';
$string['reveal'] = 'Reveal';
$string['revealall'] = 'Reveal all';
$string['revealdone'] = 'Answer key(s) revealed to the class.';
$string['revealedbadge'] = 'Key revealed';
$string['scale'] = 'Points per attempt';
$string['scale_help'] = 'Points awarded depending on the attempt at which the sign-off is validated, separated by semicolons. Example: "2 ; 1 ; 0.5" gives 2 points on the first attempt, 1 on the second, 0.5 on the third. The number of values sets the number of attempts. Once attempts run out, the sign-off is worth 0 and the answer key opens.';
$string['scaleinvalid'] = 'Invalid scale: enter positive numbers separated by semicolons, for example "2 ; 1 ; 0.5".';
$string['statusexhausted'] = 'No attempts left';
$string['statuspending'] = 'Pending';
$string['statusretry'] = 'To redo';
$string['statustodo'] = 'To request';
$string['statusvalidated'] = 'Validated';
$string['student'] = 'Student';
$string['tabcheckpoints'] = 'Checkpoints';
$string['tabgrid'] = 'Tracking grid';
$string['tabqueue'] = 'Queue';
$string['teachercomment'] = 'Comment';
$string['teacherpreview'] = 'Teacher view';
$string['total'] = 'Total';
$string['unreveal'] = 'Lock again';
$string['unrevealall'] = 'Lock all again';
$string['unrevealdone'] = 'Answer key(s) locked again.';
$string['urgent'] = 'Urgent';
$string['urgentinfo'] = 'Your request is flagged as urgent.';
$string['validate'] = 'Validate';
$string['validatedinfo'] = 'Sign-off validated on attempt {$a->attempt}: {$a->points} point(s).';
$string['visa:addinstance'] = 'Add a Visas activity';
$string['visa:grant'] = 'Handle sign-off requests';
$string['visa:manage'] = 'Manage checkpoints and answer keys';
$string['visa:request'] = 'Request a sign-off';
$string['visa:view'] = 'View sign-offs';
$string['visa:viewreport'] = 'View the tracking grid';
$string['yourtotal'] = 'Your points: {$a->points} / {$a->max}';
