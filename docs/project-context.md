# Project context manifest

Objective: offline-capable, evidence-based academic assistance and competency tracking. Phase 1 backend foundation started; health and browser-session routes are the first implementation slice. Review 01 is implemented; new visual scope is explored in Stitch. [Charter](00-project-charter.md) and [PR records](01-product-requirements.md) are canonical. [Architecture](02-system-architecture.md), [boundaries](03-domain-architecture.md), [ERD](04-database-design.md), [API](api-contract.md), [AI contract](05-ai-engine.md), [adaptive policy](06-adaptive-learning.md), [academic rights](07-knowledge-governance.md), [ADRs](adr/) and [risk register](15-risk-register.md) describe decisions and open risks.

## Manual context graph

| Requirement → journey → design inventory IDs | Component → API → owning module | Test |
|---|---|---|
| PR-01 → J01 → S01–S03 | FormField → /register, /login, /me/onboarding → Identity | AT-01 |
| PR-02 → J02/J03/J07 → S04/S06–S08/S12 | QuizQuestion / LearningTimeline → /attempts/{id}/answers/{questionId}, /courses/{id}/path → Assessment/Adaptive | AT-02, AT-08 |
| PR-02 / PR-07: Ruang Uji F2 (approved) | [LessonQuiz](../frontend/src/LessonQuiz.vue) ? lesson quiz GET/POST ? Assessment | [CourseQuizTest](../backend/tests/Feature/CourseQuizTest.php); live lesson-to-debrief and replay checks |
| PR-03 → J04/J06 → S09/S10 | TutorThread / SourcePanel → /tutor/conversations/{id}/messages and citation detail → Intelligence/Knowledge | AT-03, AT-08 |
| PR-04 → J05 → S11 | ResearchResult → /research and /sources/{id} → Research/Knowledge | AT-04 |
| PR-05 → J08/J09 → S05/S13/S14 | MasteryTrend / ScopedDataTable → /courses/{id}/mastery and /lecturer/courses/{id}/students → Analytics | AT-05 |
| PR-06 → S15/S16 | AppDialog / AppMenu → /governance/documents/{id}/reviews, /admin/ai-settings → Governance/Intelligence | AT-06 |
| PR-07 → J01–J09 | AppNavigation / ArabicBlock → design/role scope → all UI modules | AT-07 |

Read [journeys](design/02-user-journeys.md), [screens](design/03-screen-inventory.md), [components](design/05-component-mapping.md) and [tests](12-testing-strategy.md) together. Data flow: Answer → Mastery Event → Mastery State; Document Version → Chunk → Citation → AI Message. Open: owner design approvals, host compatibility, source entitlements and retention, BKT calibration.

## Graph refresh

Adaptive trace: PR-02 / PR-05 → [mastery calculation](../backend/app/Modules/Adaptive/BayesianKnowledgeTracing.php) → [reference-vector tests](../backend/tests/Unit/BayesianKnowledgeTracingTest.php). Persistence, eligible assessment integration, and calibration are not yet implemented.

Governance trace: PR-06 → local reference staging and review → Knowledge registry visibility → [CourseReferenceReviewTest](../backend/tests/Feature/CourseReferenceReviewTest.php). This covers operator publication and withdrawal; authenticated reviewer UI and connector automation remain pending.

Research discovery trace: PR-04 / J05 / S11 → [ResearchExplorer](../frontend/src/ResearchExplorer.vue) → [course reference search](api-contract.md#implemented-course-reference-registry) → Knowledge → [CourseReferenceTest](../backend/tests/Feature/CourseReferenceTest.php). The course registry UI covers local discovery and source inspection; external connector checks remain pending.

Native Tutor trace: PR-03 / J04 / S09–S10 → [CourseTutorController](../backend/app/Modules/Intelligence/CourseTutorController.php) → [native tutor and citation endpoints](api-contract.md#implemented-native-course-tutor) → [CourseTutorTest](../backend/tests/Feature/CourseTutorTest.php). Verified against the signed-in local server: matched excerpt resolved to its source version; unmatched question returned insufficient evidence. This is a partial AT-03/AT-08 slice. Graphify's local semantic refresh could not run because its Ollama client dependency is absent; this trace is the manual fallback.

The workspace wrapper exposes semantic extraction through graphify extract with a supported backend. Use only the Muamalah project scope, prefer a local approved backend, and review exclusions in [graphifyignore](../.graphifyignore) before processing. Keep secrets, student data, restricted publications, dependencies and outputs outside any extraction input. Do not point Graphify at the parent workspace. After approved changes, refresh with the verified semantic command and validate one requirement-to-test path; use this manual map if semantic extraction cannot run.

Stitch design trace: PR-02/05/07 ? [DESIGN.md](../DESIGN.md) ? [exploration](design/00-design-brief.md) ? [manifest](../design/stitch-manifest.json) ? [component registry](../design/component-registry.json) / [motion](design/11-motion-design-system.md) / [gamification](design/12-gamification-system.md) ? Assessment, Adaptive and Analytics API contracts ? AT-02, AT-05, AT-07. Owner approval is pending; no semantic graph refresh run.
Dissertation continuation trace: [alignment](research/dissertation-alignment.md) → [construct matrix](research/construct-traceability-matrix.md) → [source acquisition](research/primary-source-acquisition.md) → reference registry and native Tutor → [CourseReferenceReviewTest](../backend/tests/Feature/CourseReferenceReviewTest.php). This is a manual index; only Graphify caches were found and the CLI was unavailable in the current shell.

Withdrawal trace: source review → metadata-only historical citation endpoint → [CourseReferenceReviewTest](../backend/tests/Feature/CourseReferenceReviewTest.php). Student-facing withdrawal presentation is pending Stitch review. Manual context updated; no executable Graphify CLI available.
Authenticated review trace: explicit course appointment and lecturer membership → [CourseReferenceReviewController](../backend/app/Modules/Knowledge/CourseReferenceReviewController.php) → shared atomic publish/withdraw transitions → [CourseReferenceReviewTest](../backend/tests/Feature/CourseReferenceReviewTest.php). No reviewer appointments enabled by default; reviewer UI remains pending.
Reviewer queue trace: [Meja Telaah Sumber](design/28-source-review-workspace.md) → course-scoped metadata queue → [CourseReferenceReviewTest](../backend/tests/Feature/CourseReferenceReviewTest.php). Manual context refreshed.
Staging trace: reviewer appointment → shared [ReferenceStaging](../backend/app/Modules/Knowledge/ReferenceStaging.php) validation for CLI and API → [CourseReferenceReviewTest](../backend/tests/Feature/CourseReferenceReviewTest.php). Registration form requires a separate design scope.
DBR continuation: [methodology](13-research-methodology.md) → [design principles](research/design-principles-registry.md) → [FM-01 foundation](academic/initial-fiqh-muamalah-curriculum.md) → [versioned curriculum registry](../backend/config/fiqh_curriculum.php) → [CourseQuizTest](../backend/tests/Feature/CourseQuizTest.php). Manual index updated because Graphify CLI is unavailable in this shell.
