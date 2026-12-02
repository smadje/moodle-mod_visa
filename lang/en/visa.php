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
 * Language strings of the mod_visa module (en).
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['absentbutton'] = 'Absent (ABS)';
$string['absentdone'] = '{$a->name} — {$a->visa}: marked absent, answer key open, sign-off left out of the grade.';
$string['absenthelp'] = 'ABS (absent): the sign-off is closed, the answer key opens for this student and the sign-off does not count in the grade, which is rescaled to the activity total.';
$string['absentinfo'] = 'You were absent: this sign-off does not count in your grade. The answer key is open so that you can catch up.';
$string['absentquick'] = 'ABS';
$string['addcheckpoint'] = 'Add a checkpoint';
$string['alreadydecided'] = 'This request has already been handled.';
$string['answerkey'] = 'Answer key';
$string['answerkey_help'] = 'Answer key of the exercise. It is only sent to the student once the sign-off is validated, attempts have run out, the teacher has closed the sign-off, or the key has been revealed to the class.';
$string['answerkeyfiles'] = 'Answer key attachments';
$string['answerkeyfiles_help'] = 'Downloadable files attached to the answer key (PDF, spreadsheet, drawing…), 20 at most. They are locked like the answer key: the student can neither see nor download them until the answer key is open for them.';
$string['answerkeyfilescount'] = '{$a} attachment(s)';
$string['answerkeylocked'] = 'Answer key locked: it will open once your sign-off has been handled.';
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
$string['closebutton'] = 'Close the sign-off and open the answer key';
$string['closedinfo'] = 'Sign-off closed by the teacher: {$a} point(s). The answer key is open so that you can move on.';
$string['closedone'] = '{$a->name} — {$a->visa}: sign-off closed with {$a->points} point(s), answer key open.';
$string['closeedit'] = 'Edit the closing grade';
$string['closegroup'] = 'Close for students without sign-off ({$a})';
$string['closegroupall'] = 'Select all / none';
$string['closegroupdone'] = 'Sign-off closed for {$a} student(s): grade saved and answer key open.';
$string['closegroupinfo'] = 'Selected students get the grade below for this sign-off, can no longer request it, and the answer key opens for them. Untick those who should not be closed (absent students, for example).';
$string['closegroupnone'] = 'No student to close for this sign-off.';
$string['closegrouppending'] = '{$a} student(s) have a pending request in the queue: they are not included.';
$string['closegroupsubmit'] = 'Close for the selected students';
$string['closegrouptitle'] = 'Close for students without sign-off — {$a}';
$string['closehelp'] = 'For a student who did not request the sign-off: the grade is awarded, the sign-off can no longer be requested and the answer key opens for this student only. "Reset this sign-off" undoes the closing.';
$string['closepoints'] = 'Grade out of {$a}';
$string['closepointsinvalid'] = 'Invalid grade: enter a number greater than or equal to zero, for example 0 or 0.5.';
$string['closequick'] = 'Close';
$string['closerequests'] = 'Close requests';
$string['closetitle'] = 'Close without sign-off';
$string['closeupdate'] = 'Save the grade';
$string['code'] = 'Marker';
$string['code_help'] = 'Short name of the sign-off (letters, digits, dashes), for example "ex4". To show the button of this sign-off in the course material, write [[visa:ex4]] where you want it in a "Text and media area", under the exercise.';
$string['codetaken'] = 'This marker is already used by another sign-off in this course.';
$string['commentplaceholder'] = 'Comment (optional)';
$string['confirmdeletecp'] = 'Delete checkpoint "{$a}"? Its requests, results and answer key will be permanently deleted.';
$string['confirmreset'] = 'Reset this sign-off for this student? Attempts and points for this sign-off will be cleared; the request history is kept.';
$string['confirmreveal'] = 'Reveal the answer key of "{$a}" to the whole class? Pending requests on this sign-off will be closed without using an attempt, and sign-offs not validated will stay at 0.';
$string['confirmrevealall'] = 'Reveal all answer keys to the whole class? Pending requests will be closed without using an attempt, and sign-offs not validated will stay at 0.';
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
$string['gradeadjusted'] = 'Rescaled grade (absence): "Absent" sign-offs do not count.';
$string['history'] = 'History';
$string['labelcolon'] = '{$a}:';
$string['marker'] = 'Marker to write in the course material';
$string['markerinfo'] = 'To show a sign-off in the course material, write its marker where you want it in a "Text and media area", under the exercise. The request button, the status and the answer key will show there, without the student leaving the course page.';
$string['markerunknown'] = 'Unknown sign-off marker: "{$a}". Check the marker in the "Checkpoints" tab of the Visas activity. (Only teachers see this message.)';
$string['memo'] = 'Teacher memo';
$string['memo_help'] = 'Questions to ask and points to check. Shown in the queue, never visible to the student.';
$string['modulename'] = 'Visas';
$string['modulename_help'] = 'The Visas activity tracks oral sign-offs at the checkpoints of a lesson sequence: the student requests a sign-off, the teacher handles it from a queue, and the answer key of the exercise only opens once the sign-off has been handled.';
$string['modulenameplural'] = 'Visas';
$string['noanswerkey'] = 'No answer key has been provided for this sign-off.';
$string['nocheckpoints'] = 'No sign-off has been defined yet.';
$string['nocheckpointsteacher'] = 'No checkpoint yet. Add them in the "Checkpoints" tab.';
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
$string['qstatus6'] = 'Closed by the teacher (manual grade)';
$string['qstatus7'] = 'Absent';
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
$string['statusabsent'] = 'Absent';
$string['statusclosed'] = 'Closed';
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
$string['yourtotaladjusted'] = 'Your grade: {$a->grade} / {$a->max}';
$string['yourtotaladjustedinfo'] = 'Rescaled grade: sign-offs where you were absent do not count.';
