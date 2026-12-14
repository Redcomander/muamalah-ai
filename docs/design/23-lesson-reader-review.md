# E - Course Lessons and Lesson Reader

**Status:** Approved for implementation by the project owner. Find both E screens in the [Stitch project](https://stitch.withgoogle.com/projects/8818818675574328294); verified identifiers and file resources are in the [manifest](../../design/stitch-manifest.json). Existing Learning Path approval is unchanged.

- **Course Lessons:** extend the existing Kelas detail with a flat, ordered index and text completion states. Do not report a lesson count, completed state or progress percent until computed from the live API.
- **Lesson Reader:** use a narrow reading measure, Lora heading, quiet navigation back to the course, and a reading status note in the margin. Flatten the generated objectives and context boxes into open sections, consistent with the approved objection to generic cards. Leave unpublished items out of the list and preserve the missing-access state.
- **Completion:** an enrolled student's Tandai selesai action records reading completion only; it is not a grade or mastery statement. The lecturer can read but has no completion control. Disable pending submissions, retain a retryable error, and show Selesai only after server acknowledgement.
- **Responsive follow-through:** use a single column on phones with context placed after the title and before or after the reading according to reading order. Existing mobile navigation stays labeled and usable without hiding the completion action. Mobile and dark-mode renders are pending; these are desktop mockups, not wired prototypes.
- **Content:** use the original sample text delivered by Laravel, not generated mock content or counts. The API already supports the lesson index, scoped detail and idempotent completion; the Vue lesson route now consumes these endpoints.

Proposed approval scope: course lesson index and reader only. Quizzes, grade, mastery, and course-wide progression are separate.
