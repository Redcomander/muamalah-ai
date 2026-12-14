# Module boundaries

| Module | Owns | Public interaction |
|---|---|---|
| Identity | Users, roles, permissions, student profiles | Actor and scope checks |
| Academic | Domains, courses, modules, lessons, enrollments, lecturer assignments | Publish course; resolve roster/domain |
| Learning | Paths and sessions | Resume session; assemble next actions |
| Assessment | Assessments, question revisions, attempts, answers | Score on server and emit assessment evidence |
| Adaptive | Competencies, prerequisite DAG, parameter versions, mastery events/states | Apply evidence; recommend eligible activities |
| Knowledge | Publications, documents, chunks, concepts and typed edges | Find approved evidence and versioned locators |
| Research | Connectors, cursors and synchronization | Search local index; ingest staged records |
| Intelligence | Conversations, messages, citations, AI audits | Classify, retrieve and respond |
| Analytics | Scoped read projections | Student timeline and cohort summaries |
| Governance | Academic review, access and retention policy, audits | Approve/withdraw sources and record decisions |

Assessment and Adaptive share one transactional use case for accepted answers and mastery changes. Analytics consumes committed records, never mutates mastery. Knowledge and Governance check publication eligibility both at retrieval and on citation expansion. Seed Fiqh Muamalah and Islamic Economics as configured domains/taxonomy; never branch on a fixed domain name inside assessment, retrieval or adaptive engines. Verify a second test domain can use the same workflows and that evidence does not cross domains implicitly.
