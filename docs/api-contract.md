# REST contract

Prefix /api/v1, JSON, UTC RFC 3339 timestamps, opaque string IDs. Same-origin browser auth: GET /sanctum/csrf-cookie, then session login with X-XSRF-TOKEN; rotate session on login, invalidate on logout. Never place tokens in local storage. Public registration creates a student only; enrollment is separately authorized.

| Method and relative path | Actor | Body / result |
|---|---|---|
| POST /register, /login, /logout | public, public, signed-in respectively | Register name/email/password, login email/password; logout 204 |
| GET /me; PATCH /me/onboarding | signed-in | Profile and scope; update allowlisted profile fields |
| GET /courses; GET /courses/{id}; GET /lessons/{id} | enrolled | Scoped summaries, syllabus and published lesson |
| GET /courses/{id}/path; GET /courses/{id}/mastery | enrolled | Items with prerequisite reasons; mastery category, probability and evidence timeline |
| POST /assessments/{id}/attempts | enrolled | Start/resume; return immutable assessment revision and safe question payload |
| PUT /attempts/{id}/answers/{questionId} | owner | selectedOptionId; return scored feedback and committed mastery event IDs |
| POST /attempts/{id}/submit | owner | Finalize once; report result and next steps |
| GET /research?q=&domainId=&type=&cursor= | entitled | Local results with rights status, cursor and optional sync freshness |
| GET /sources/{id} | entitled | Provenance and allowed material only |
| POST /tutor/conversations | enrolled | courseId; conversation ID |
| POST /tutor/conversations/{id}/messages | owner | text; [structured response](05-ai-engine.md) |
| GET /tutor/messages/{id}/citations/{citationId} | owner | Live rights-checked source locator and permitted excerpt |
| GET /lecturer/courses/{id}/students | assigned lecturer | Cursor-paginated roster summaries |
| POST /governance/documents/{id}/reviews | reviewer | revisionId, decision, reason; append review and update eligibility |
| GET /admin/ai-settings; PATCH /admin/ai-settings | admin capability | Provider mode only; secret and URL are deployment config |

POST mutations requiring replay safety take Idempotency-Key, scoped by actor, route and request hash; repeat returns original result; different payload returns 409. Answer PUT allows identical replay but rejects replacing locked scored evidence. Verify ownership on all nested IDs; conceal inaccessible objects with 404. 422 errors include stable field codes; 429 includes Retry-After; 503 means temporary unavailable, not insufficient evidence. Envelope: {data, meta:{requestId,nextCursor?}} or {error:{code,message,fields?},meta:{requestId}}. Public and login rates are separate from tutor/import budgets. Never log authorization material or raw tutor text in operational logs.

## Implemented starter diagnostic slice

These same-origin, authenticated endpoints are for the public-course preview and do not replace the planned course-scoped assessment API.

- GET /api/v1/learning/starter-diagnostic returns the versioned question, choice labels keyed by option ID, a passed flag, and the starter recommendation if unlocked. It never returns the answer key.
- POST /api/v1/learning/starter-diagnostic accepts submissionId (UUID), questionKey, and option. Laravel scores the response and returns correctness and explanatory feedback. An identical replay returns the prior result; reusing a UUID with a different payload returns 409. A stale question key or unknown choice returns 422. The user ID and score are never accepted from the client.
- A correct attempt unlocks the starter recommendation for that account and question version. Later incorrect retries cannot relock it. This is not a BKT or course completion event.

## Implemented course membership slice

`GET /api/v1/courses/{course}/curriculum` returns the versioned Fiqh Muamalah outline for members of the configured course only. Draft modules are ordered by unit. `publishedLessonSlugs` lists only currently published, linked pilot lessons and does not mark their containing module published. No changes to the existing lesson or path response.

- GET /api/v1/courses lists only courses assigned to the authenticated account; an unassigned account receives an empty list.
- GET /api/v1/courses/{slug} returns the assigned course and the caller's course-specific student or lecturer role; unknown and unauthorized courses return 404.
- GET /api/v1/courses/{slug}/roster is limited to the assigned lecturer and returns student names only, plus an optional nextCursor (request parameter: cursor). A student or unrelated lecturer receives 404.
- There is no browser membership-grant API. The starter Learning Path remains a standalone practice surface; it does not read course materials or create course-specific mastery.

## Implemented course lesson slice

- GET /api/v1/courses/{course}/lessons lists published lesson summaries in course order for assigned members only. The response has slug, title, position and the caller's completed flag.
- GET /api/v1/courses/{course}/lessons/{lesson} additionally returns sections (each has a heading and plain-text paragraphs). Unassigned, unpublished, future or cross-course lessons return 404.
- PUT /api/v1/courses/{course}/lessons/{lesson}/completion records reading completion for the authenticated enrolled student. No request body is required. Replays return the original completedAt timestamp and do not create duplicates. Lecturers can read assigned course lessons but cannot write completion. This endpoint does not change scores, mastery or the starter diagnostic result.

## Implemented lesson quiz slice

Lesson detail includes `quizAvailable`, which is true for students when a quiz is configured. The reader offers the quiz link only when this flag and `completed` are both true. The quiz endpoint remains authoritative for access and unlocking.

At /api/v1/courses/{course}/lessons/{lesson}/quiz, GET returns revision, unlocked, and keyed questions with choices only (empty until the assigned student completes reading). POST accepts submissionId (UUID), revision and keyed answers, returning the number correct, total and explanatory feedback per question. Unauthorized access or unknown quizzes return 404; locked and stale submissions return 409; missing or invalid choices return 422. An identical replay returns the saved result; UUID reuse with a different payload returns 409. This is scored practice, not a grade or BKT event.

## Implemented course reference registry

`POST /api/v1/courses/{course}/reference-review` accepts the same staging fields as the operator JSON import. Only an appointed course lecturer can stage a version. Returns 201 with slug, version and `staged` status, 409 for an existing version, and 422 for invalid metadata or content. Supplied lifecycle fields are ignored. Staging never exposes the version to students or Tutor.

Course detail includes the boolean `canReviewReferences` to show the review workspace entry point. The review routes still independently enforce authentication and appointment.

`GET /api/v1/courses/{course}/reference-review` lists metadata of exact source versions for appointed course lecturers only. Optional `status` is `staged` (default), `published`, or `withdrawn`; pagination uses `cursor` and `meta.nextCursor`. The queue exposes neither excerpts nor internal review notes.

`GET /api/v1/courses/{course}/reference-review/{reference}/{version}` allows the same reviewers to inspect provenance, access, rights and an exact version. Excerpt and stored translation are returned only for excerpt-enabled, non-withdrawn versions. This endpoint does not use machine translation.

`POST /api/v1/courses/{course}/references/{reference}/{version}/review` accepts `decision` (`publish` or `withdraw`) and a required `reason`. Only authenticated lecturers explicitly appointed for that course can transition the exact version. Returns 204 on success, 404 for inaccessible versions or courses, 409 for invalid state transitions, and 422 for invalid input. Actor identity derives from the session.

`GET /api/v1/courses/{course}/reference-history/{reference}/{version}` resolves a formerly published, withdrawn version for current course members. It returns citation identity, title, attribution, locator and withdrawal date/status only. It never returns excerpts, translations, operator identities or internal review reasons. Drafts, active versions and non-member requests return 404 (unauthenticated requests return 401). The existing reference detail endpoint still returns 404 after withdrawal.

The reference list, version detail and native Tutor citations expose nullable `sourceCategory`, `authorityScope` and `jurisdiction`. These are descriptive and do not change ranking, rights, eligibility, or existing version identifiers. Legacy records can omit classification; a null category is not equivalent to secondary study. Staging validates category against the shared six-category vocabulary.

- GET /api/v1/courses/{course}/references returns the published, non-withdrawn metadata visible to an assigned student or lecturer, with cursor pagination. The list never returns excerpts.
- Optional filters: `q` (literal substring of title or attribution, up to 120 characters), `type` (source type, up to 50 characters), and `accessLevel` (`metadata_only` or `excerpt`). Filters combine and cannot expand access or match excerpt text. For the next page, send `meta.nextCursor` as `cursor` with the same filters. Invalid filters return 422.
- GET /api/v1/courses/{course}/references/{reference}/{version} resolves the stable citation reference and returns title, version, attribution, type, locator, provenance, rights note and access level. An excerpt is returned only for excerpt access; metadata-only returns null. Unassigned users, unpublished/future versions, withdrawn versions and unknown rights states cannot resolve the record.
- The local seed is an original practice note, not a verified academic publication or fatwa. The registry does not expose ingest or an academic approval workflow.

## Implemented native course tutor

Reference list/detail and Tutor citations include `referenceTier` (`primary_normative`, `secondary_study`, or null for legacy unclassified entries). Reference listings can filter by `referenceTier`. Tutor requests can set `primaryOnly: true` to exclude secondary and unclassified evidence; no match returns insufficient evidence. This is an explicit retrieval option, not an automatic legal-query classifier or a ruling generator.

Tutor claims preserve the original string in `text` and include optional reviewed `indonesianTranslation`. Reference detail exposes a translation only when excerpt access is allowed, with `translationKind` set to `reviewed`, `machine`, or null. List results expose neither original nor translated excerpt.

`POST /api/v1/courses/{course}/tutor/answers` accepts `{"question":"Kapan waktu pengambilan?"}` (1–500 characters) from a signed-in course member using the existing CSRF flow. It returns `data` with `requestId`, `status` (`answered` or `insufficient_evidence`), `provider: native`, `mode: extractive`, `claims`, `citations`, and `limitations`. Each claim contains an exact registry excerpt and citation IDs. Each citation includes its version, title, attribution, locator, provenance, and same-origin `detailPath`. Opening that path enforces current membership and source rights. No source match returns empty claims and citations. The action is rate-limited, stateless, and does not store questions or require an external model.

## Implemented competency check

GET and POST /api/v1/courses/{course}/lessons/{lesson}/competency-check use the lesson quiz request shape and require an enrolled student and completed reading. They are separate from practice. Unlocked GET returns prompts and choices before submission and the same student's completedResult afterward. POST scores server-side and records masteryEvidence from configured item mappings in the same transaction as the attempt. Estimates use provisional parameters; they are not grades. An identical replay returns the saved result; a changed payload or second submission for the same revision returns 409. Existing practice attempts never contribute evidence.

## Implemented course path recommendation

An all-correct focused practice attempt after the current competency check clears that practice recommendation, not the competency estimate. Failed or older attempts do not clear it. The path can suggest the next outstanding focus or respond with `review_result` and reason `focused_practice_completed` when there is no remaining activity.

A foundation-band recommendation points to practice only when the lesson has items mapped to that competency; otherwise it points back to reading. The practice GET and POST endpoints accept the same optional `focus` competency ID from the recommendation. Focused practice serves only the mapped questions and has a distinct revision. Unknown focus returns 404; omitting focus preserves the normal quiz. Neither form of practice writes mastery evidence.

GET /api/v1/courses/{course}/path is private to an enrolled student. It returns one recommendation (or null) drawn from published lessons in curriculum order. The action is read_lesson, take_competency_check, practice, or review_result, with a reason and lesson identity. An unassessed check carries no mastery evidence. A foundational estimate can trigger practice or rereading; its evidence includes the skill, band, assessment revision, and parameter version. This deterministic slice uses saved competency results, not practice scores or AI-generated inferences. The existing Learning Path frontend is unchanged.
