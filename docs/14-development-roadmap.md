# Development roadmap

| Stage | Entry | Exit |
|---|---|---|
| Phase 0 | Master prompt | Design/specification handoff and documented verification limits; no production changes |
| Phase 1 backend foundation | Owner authorizes start; local PHP/Composer/MySQL and hosting capability verified before dependent work | Module boundaries, roles, datasource, migrations in local/staging only and contract tests |
| Phase 1 design/frontend | Stitch access; owner approves each relevant UI scope before coding | Connected P0 design then implementation matched to approved revision; AT-07 |
| Prototype integration | Approved synthetic or licensed seed corpus; backend and approved UI available | Demonstrate PR-01–06, AT-01–09 and cPanel offline fallback |
| Later validation | Institutional approval and study design | Calibrated BKT and review of academic quality; P1 screens prioritized separately |

Phase 1 backend foundation is authorized. Frontend implementation still requires approval of the relevant Stitch scope.

## Phase 1 progress

### DBR and curriculum continuation

These work packages extend, not replace, completed milestones. [DBR methodology](13-research-methodology.md) and the [initial curriculum](academic/initial-fiqh-muamalah-curriculum.md) supersede conflicting research and scope assumptions. FM-01 is the first complete reusable module; the Akad pilot remains operational.

| Package | Scope and current gate |
|---|---|
| WP-01 | DBR and Islamic Education alignment documented; proposal-specific traceability awaits the approved proposal. |
| WP-02 | Twelve-topic registry and read API; new Jejak Akad design requires review. |
| WP-03 | Curate FM-01 sources under existing governance; academic approval before publication. |
| WP-04 | Build complete FM-01 learning loop after content and design approval. |
| WP-05 | Validate adaptive evidence, differentiated paths and calibration needs. |
| WP-06 | Extend lecturer workspace to assessment review, monitoring and intervention. |
| WP-07 | Expand the reviewed FM-01 template through FM-12. |
| WP-08 | Enhance discovery and grounded, competency-aware AI; optional generation only after evidence validation. |
| WP-09 | Version and trace approved DBR instruments, evidence, reflection and revisions. |
| WP-10 | Acceptance, hosting verification, staging and authorized deployment. |

- Dissertation continuation: [M01 alignment audit](research/dissertation-alignment.md) completed. [M02 source acquisition](research/primary-source-acquisition.md) and additive source context API are ready for review. Candidate excerpts and materially new source presentation are not published or implemented pending their academic and Stitch gates.

- Adaptive learning: the provisional Bayesian Knowledge Tracing engine and internal evidence ledger are implemented and tested. A separate competency check now records evidence for two mapped skills. Its approved student flow is live locally. Parameter administration, recommendations, and dashboards remain pending. Existing Ruang Uji practice does not update mastery.

- Backend foundation: Laravel bootstrap, health endpoint and same-origin browser sessions. The first diagnostic is server-scored and stores private, replay-safe attempts per account; a correct attempt unlocks the starter recommendation. Course enrollment and lecturer assignments now scope course details and roster access. The first published lesson and per-student reading completion are available through course-scoped APIs. The Vue course lesson index and Lesson Reader implement approved scope E. The first course quiz is server-scored and persistent, and its approved [Ruang Uji flow](design/24-course-quiz-review.md) is implemented in Vue. Course-scoped source metadata and permitted excerpts are available through the reference API. The native tutor endpoint now returns inspectable course excerpts or insufficient evidence. The approved Tutor UI now connects the native endpoint and versioned citations. Research Explorer is now connected to the course registry. External source ingest and model-assisted responses remain pending.
- Interface: bilingual copy convention is adopted. Review 01 is approved and implemented in the Vue frontend. Remaining P0 screens follow the Stitch design and approval workflow. Exploration does not reopen Review 01 implementation.
- Deployment: local Laragon provides PHP 8.3 and MySQL 8.4 client binaries. Target cPanel verification is still required before staging or production deployment.

## AI and references remain core scope

- Research discovery backend: course members can now search source title or attribution and filter by source type or access level. Results remain metadata-only and local to the course. The Research Explorer UI now uses this API. External source ingestion is not implemented.

The prototype is an AI-assisted academic learning app, not just a course reader. The AI Tutor and Research Explorer must share a curated, rights-aware source registry. Tutor claims must link to inspectable evidence with source title, attribution and a locator when verified. Show when evidence is insufficient, distinguish native and model-assisted responses, and keep local search and native evidence-based assistance usable without an external provider. Native Tutor and citation inspection are available in the local app; Research Explorer is also available; provider functionality remains pending. See [product requirements](01-product-requirements.md) and [acceptance tests](12-testing-strategy.md).
