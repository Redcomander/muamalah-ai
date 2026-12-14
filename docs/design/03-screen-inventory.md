# Screen inventory

Internal IDs, not Stitch screen IDs. P0 follows the requested presentation order; P1 follows after P0. Produce representative 1440, 1280, 768 and 390 px frames; see [responsive specifications](06-responsive-design.md).

| ID | Priority | Screen | Requirement | Audience | Key content | Exit |
|---|---|---|---|---|---|---|
| S01 | P0 | Landing | PR-01 | Public | Hero, scope and register/login | S02 |
| S02 | P0 | Login and registration | PR-01 | Public | Session forms, validation and retry | S03 |
| S03 | P0 | Student onboarding | PR-01 | Student | Profile, enrollment status and resume | S04 |
| S04 | P0 | Diagnostic assessment | PR-02 | Student | Progress, answer, feedback, completion | S06 |
| S05 | P0 | Student dashboard | PR-05 | Student | Next activity and recent evidence | S06 / S13 |
| S06 | P0 | Learning Path | PR-02 | Student | Roadmap/list with locked reasons | S07 |
| S07 | P0 | Course detail | PR-02 | Student | Syllabus and competency goals | S08 |
| S08 | P0 | Academic lesson reader | PR-02 | Student | Headings, RTL excerpts and reading actions | S09 / S12 |
| S09 | P0 | AI Tutor | PR-03 | Student | Thread, composer, answer mode and evidence status | S10 |
| S10 | P0 | AI citation and source panel | PR-03 | Student | Locator, attributed excerpt and rights status | S09 |
| S11 | P0 | Research Explorer | PR-04 | Student | Filter/search results and freshness | S10 |
| S12 | P0 | Quiz and assessment | PR-02 | Student | Question, progress, feedback and retry | S13 |
| S13 | P0 | Competency analytics | PR-05 | Student | Mastery and evidence list | S06 |
| S14 | P0 | Lecturer dashboard | PR-05 | Lecturer | Assigned course and roster | S21 (P1); P0 inline detail |
| S15 | P0 | Knowledge management | PR-06 | Reviewer | Review queue, provenance and withdrawal | S15 |
| S16 | P0 | AI provider settings | PR-06 | Admin | Mode, health state and fallback | S16 |
| S17 | P1 | Knowledge Graph Explorer | PR-04 | Student | Evidence-backed edges and list fallback | S18 |
| S18 | P1 | Journal Reader | PR-04 | Student | Reading layout and rights disclosure | S19 |
| S19 | P1 | Research comparison | PR-04 | Student | Comparable source fields and view differences | S22 |
| S20 | P1 | Case Study Laboratory | PR-02 | Student | Scenario, evidence and response | S12 |
| S21 | P1 | Student monitoring | PR-05 | Lecturer | Scoped drilldown and assessment timeline | S14 |
| S22 | P1 | Academic Notebook | PR-04 | Student | Source-linked notes | S23 |
| S23 | P1 | Research timeline | PR-04 | Student | Chronological research with filters | S18 |
| S24 | P1 | Advanced academic administration | PR-06 | Admin | Domain governance and audit | S15 |

## Stitch generation batches

1. Three visual directions, each dashboard and learning journey; provisional DESIGN.md.
2. Landing, login, registration, onboarding, diagnostic, dashboard, adaptive journey, course detail and academic lesson.
3. AI Tutor, citation panel, Research Explorer, journal reader, research comparison and knowledge graph.
4. Adaptive quiz, flashcards, Case Study Laboratory, achievement, recap and competency analytics.
5. Lecturer dashboard, monitoring, course management, knowledge governance and AI provider settings.
6. Tablet/mobile, light/dark, loading, empty, error, offline and accessibility states.

Stitch project groups are logical labels, not assumed canvas capabilities. Batch 2 and later follow owner direction approval. Current prototype delivery scope and later research validation remain distinct.
