# mod_visa — Oral sign-offs for Moodle

*[Version française](README.fr.md)*

A Moodle activity module that manages **oral checkpoints ("sign-offs", *visas* in French)** in a
teaching sequence: the student requests a sign-off from the course page, the teacher validates it
orally, and the answer key of the exercise only opens once the sign-off has been processed.

Current version: **1.0.0** (Moodle 5.0 to 5.3).

## Screenshots

| Teacher | Student |
| --- | --- |
| ![Queue of pending sign-off requests](.github/screenshots/01_queue.png)<br>*The queue: who to see next* | ![Request button on the course page](.github/screenshots/07_student_request_button.png)<br>*Requesting a sign-off from the course page* |
| ![Tracking grid of the class](.github/screenshots/02_tracking_grid.png)<br>*The tracking grid of the class* | ![Answer key opened after the sign-off](.github/screenshots/08_student_answer_key_open.png)<br>*The answer key opens once the sign-off is handled* |

## How it works

1. The teacher adds a "Visas" activity to the course and defines its checkpoints
   (one per exercise that needs a sign-off).
2. The teacher writes the marker of each sign-off, for example `[[visa:ex4]]`, under the matching
   exercise in a "Text and media area" on the course page.
3. At that spot, the student sees the status of the sign-off and the "Request the sign-off"
   button. The student never leaves the course page.
4. The teacher processes the requests from the queue: "Validate" or "To redo".
5. The answer key of the exercise is displayed under the button as soon as the sign-off has been
   processed.

Locking is selective: the following exercises stay visible, only the answer key of the exercise
under sign-off is locked.

## Checkpoints

Each checkpoint is set up in the "Checkpoints" tab of the activity:

| Field | Purpose |
| --- | --- |
| Title | Displayed name, for example "Sign-off exercise 4". |
| Marker | Short name to write in the course material: `[[visa:marker]]`. Unique in the course. |
| Points per attempt | Points depending on the attempt at which the sign-off is validated, for example `2 ; 1 ; 0,5`. The number of values sets the number of attempts. |
| What is expected | What the student must be able to present. Visible to the student. |
| Teacher memo | Questions to ask, points to check. Never visible to the student. |
| Answer key | Formatted text, with images. |
| Answer key attachments | Downloadable files (PDF, spreadsheet, drawing…), 20 at most. |

The answer key and its attachments are locked together: until the answer key is open for a
student, that student can neither read it nor download the files, even with the direct link.

## For the student

- One sign-off at a time: a second request made while a first one is pending marks the first one
  as **urgent**.
- The position in the queue is displayed; the request can be cancelled without losing an attempt.
- After a "To redo", the teacher's comment is displayed and one attempt is used.
- No attempts left: 0 points for this sign-off and the answer key opens.

## For the teacher

### Queue

The queue serves the students who are furthest behind first. The order is: position of the
sign-off in the sequence (a request for sign-off 1 comes before a request for sign-off 2), then
urgent requests, then arrival order. Urgency therefore only ranks requests for the same sign-off.
Each card shows the teacher memo of the sign-off, the attempt number and the points at stake.
Three decisions: "Validate", "To redo", "Cancel the request". The queue refreshes by itself.

### Tracking grid

Students in rows, sign-offs in columns, total in the last column. Clicking a cell opens the
student's page for that sign-off (history, validation while walking around the class, "Give back
one attempt", "Reset this sign-off").

### Closing without sign-off

For a student who did not request the sign-off (not enough work, too slow):

- **In the grid**: each "To request" or "To redo" cell offers a grade field (0 by default) and a
  "Close" button.
- **In bulk**: the "Close for students without sign-off" button under the header of a sign-off
  opens a page with the common grade and the list of students concerned, ticked by default.
  Students with a pending request in the queue are not included.
- **On the student's page**: same action, with a comment.

Effect: the grade is awarded (capped at the first-attempt points), the sign-off is closed and the
answer key opens for that student only. No attempt is used.

### Absence ("ABS" button)

Next to "Close", in the grid and on the student's page. The sign-off is closed, the answer key
opens for the student and the sign-off is **left out of the grade**:

    grade = points earned ÷ points available excluding "Absent" sign-offs × activity total

Example: 4 sign-offs worth 2.5 points each; a student absent for one of them earns 5 points on
the other three; the grade is 5 ÷ 7.5 × 10 = 6.67 / 10. The rescaled grade is shown in orange in
the grid and to the student, and the gradebook carries the note "Rescaled grade (absence)".
Absent for every sign-off: no grade.

### Undoing a closing or an absence

On the student's page, "Reset this sign-off": the grade is removed, the answer key is locked
again and the sign-off can be requested again. The attempts already used for that sign-off are
erased; the request history is kept.

### Revealing the answer key to the class

"Reveal" (one sign-off) or "Reveal all" opens the answer key to every student. Pending requests
are closed without using an attempt and sign-offs that are not validated stay at 0.
"Lock again" undoes the reveal.

### Opening and closing requests

"Close requests" prevents new requests without changing the sign-offs already processed.

## Sign-off statuses

| Status | Answer key | Counts in the grade |
| --- | --- | --- |
| To request | Locked | — |
| Pending | Locked | — |
| To redo | Locked | — |
| Validated | Open | Points of the attempt at which it was validated |
| No attempts left | Open | 0 |
| Closed | Open | Grade entered by the teacher |
| Absent | Open | No: sign-off left out of the grade |

## Grades

The activity grade is the sum of the sign-off points, out of the sum of the first-attempt points.
It is sent to the gradebook at each decision.

## Capabilities

| Capability | Default roles | Allows |
| --- | --- | --- |
| `mod/visa:view` | Student, teachers | Viewing the sign-offs |
| `mod/visa:request` | Student | Requesting a sign-off |
| `mod/visa:grant` | Teachers | Processing requests, closing, marking absent, revealing |
| `mod/visa:viewreport` | Teachers | Viewing the tracking grid |
| `mod/visa:manage` | Editing teacher | Managing checkpoints and answer keys |

## Personal data

The plugin stores, for each student, the sign-off requests (date, attempt number, decision,
teacher comment, teacher who decided) and the current status and points for each checkpoint.
It does not send any data to an external service. The Moodle privacy API is implemented (export
and deletion).

## Installation

1. Copy the content of this repository into `mod/visa` (or install the ZIP from
   *Site administration > Plugins > Install plugins*).
2. Complete the installation from the administration notifications.

No dependency on other plugins and no post-installation step.

Sites running an earlier beta must first upgrade to build 2026120207 (first 1.0-beta5 build),
which renames the answer key fields and file areas. Course backups made before that build can
no longer be restored.

Backup and restore (answer keys and attachments included), course reset and the privacy API are
supported.

## Languages

The interface is available in English and French. The package distributed through Moodle
Marketplace contains the English strings only, as required; the French strings are in this
repository (`lang/fr`) and will be offered through the Moodle translation site.

## Bug reports and source code

- Source code: <https://github.com/smadje/moodle-mod_visa>
- Bug reports and feature requests: <https://github.com/smadje/moodle-mod_visa/issues>

## Changelog

- **1.0.0**: first stable release. Tested on Moodle 5.0 to 5.3, with PostgreSQL and MariaDB.
- **1.0-beta5**: code comments and internal names in English (the answer key fields and file
  areas are renamed), English README, Moodle coding style. No functional change.
- **1.0-beta4**: queue sorted by sign-off order, to serve the students who are furthest behind
  first.
- **1.0-beta3**: closing without sign-off (student's page, grid, bulk), absence with rescaled
  grade, answer key attachments.
- **1.0-beta2**: sign-off directly on the course page (`[[visa:code]]` marker).

## Licence

GNU GPL v3 or later. See [COPYING.txt](COPYING.txt).
