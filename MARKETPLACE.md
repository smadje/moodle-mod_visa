# Moodle Marketplace listing texts

Texts to paste into the Moodle Marketplace submission form. This file is not part of the
installed plugin package.

## Plugin name

Visas — Oral sign-offs

## Component

`mod_visa`

## Short description

Oral checkpoints in a course: students request a sign-off from the course page, the teacher
validates it from a queue, and the answer key of the exercise only opens once the sign-off has
been processed.

## Full description

**Visas** digitises the oral sign-offs a teacher gives at the checkpoints of a teaching sequence.
Instead of students queuing at the teacher's desk, each student requests a sign-off under the
exercise concerned, directly on the course page, and carries on working while waiting.

**How it works**

- The teacher defines one checkpoint per exercise that needs a sign-off, with a scale of points
  per attempt, a private memo of questions to ask, and an answer key (text, images and
  attachments).
- A marker such as `[[visa:ex4]]` written in a "Text and media area" displays the sign-off
  button, its status and, later, the answer key at that exact spot. Students never leave the
  course page.
- Requests arrive in a queue that refreshes by itself. The teacher validates the sign-off or
  sends the student back to redo the exercise, with an optional comment.
- The answer key of an exercise stays locked for a student until the sign-off is validated, the
  attempts have run out, or the teacher closes it. The following exercises remain visible.

**Designed for the classroom**

- The queue serves the students who are furthest behind first: a request for an early sign-off
  comes before a request for a later one.
- Points can decrease with each attempt (for example 2, then 1, then 0.5), so that preparing
  before asking is rewarded.
- A tracking grid shows every student and every sign-off at a glance, with the total.
- A student who did not request a sign-off can be closed with a grade (0 by default), one by one
  from the grid or in bulk, which opens the answer key so that the student can move on.
- An absent student can be marked "ABS": the sign-off is left out and the grade is rescaled to
  the activity total.
- The answer key can be revealed to the whole class at any time.

**Integration**

- Grades are sent to the gradebook.
- Backup and restore, course reset and the privacy API are supported.
- No dependency on other plugins, no external service, no post-installation step.

**Personal data**

For each student, the plugin stores the sign-off requests (date, attempt number, decision,
teacher comment, teacher who decided) and the current status and points for each checkpoint.
No data is sent outside the Moodle site.

**Requirements**

Moodle 5.0 or later. The interface is available in English; a French translation is maintained
by the author.

## Licence

GNU GPL v3 or later

## Links

- Source code: https://github.com/smadje/moodle-mod_visa
- Issue tracker: https://github.com/smadje/moodle-mod_visa/issues
- Documentation: https://github.com/smadje/moodle-mod_visa#readme
