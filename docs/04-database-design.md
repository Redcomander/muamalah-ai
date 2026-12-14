# Database design

Conceptual model: academic scope contains curriculum, competencies and sources; a student's enrollment grants learning access; submitted evidence updates mastery; approved, licensed document versions ground tutor messages.

~~~mermaid
erDiagram
 DOMAIN ||--o{ COURSE : contains
 DOMAIN ||--o{ COMPETENCY : defines
 COURSE ||--o{ MODULE : contains
 MODULE ||--o{ LESSON : contains
 USER ||--o{ ENROLLMENT : holds
 COURSE ||--o{ ENROLLMENT : scopes
 ENROLLMENT ||--o{ MASTERY_STATE : tracks
 COMPETENCY ||--o{ MASTERY_STATE : measured_by
 MASTERY_STATE ||--o{ MASTERY_EVENT : records
 BKT_VERSION ||--o{ MASTERY_EVENT : parameterizes
 COURSE ||--o{ ASSESSMENT : offers
 ASSESSMENT ||--o{ ATTEMPT : instances
 ENROLLMENT ||--o{ ATTEMPT : owns
 ATTEMPT ||--o{ ANSWER : contains
 ANSWER ||--o{ MASTERY_EVENT : supplies
 PUBLICATION ||--o{ DOCUMENT : manifests
 DOCUMENT ||--o{ CHUNK : segments
 ENROLLMENT ||--o{ CONVERSATION : owns
 CONVERSATION ||--o{ MESSAGE : contains
 MESSAGE ||--o{ CITATION : cites
 CHUNK ||--o{ CITATION : grounds
~~~

Logical catalog. Use opaque public IDs, internal unsigned bigint PKs, UTC timestamps, utf8mb4, decimal(12,10) probabilities (compute at full precision before writing), required FKs unless optional. U = unique, I = lookup index in indicated order. Index remaining FKs. Student-owned rows inherit authorization from enrollment or user; domain records are custodied by academic staff. Referential rules below supersede default RESTRICT.

| Table | Fields, keys and constraints |
|---|---|
| users; student_profiles | users(email normalized U, password_hash, status); profiles(user_id U, locale, onboarding_status) |
| roles; permissions; role_permissions; user_roles | roles/permissions(code U); grant pairs U; administrative permissions do not confer course access |
| domains; courses; modules; lessons | domains(slug U); courses(domain_id, slug U as pair); modules(course_id, position U as pair); lessons(module_id, position U as pair, status, body, language) |
| enrollments; lecturer_assignments | enrollments(user_id, course_id U as pair, status); assignments(lecturer_id, course_id U as pair); I(course_id,status) on enrollments |
| competencies; course_competencies; lesson_competencies | competencies(domain_id, code U as pair); junctions U on both keys; reject domain mismatch |
| competency_prerequisites | U(competency_id, prerequisite_id); reject self/cross-domain edges and cycles under a domain lock; reverse I(prerequisite_id) |
| bkt_parameter_versions; bkt_active_versions | versions(competency_id, version U as pair, p_init, learn, guess, slip, thresholds, provisional, effective_at); active pointer U(competency_id), same-competency FK |
| mastery_states; mastery_events | states U(enrollment_id, competency_id), p_mastery, sequence; events U(state_id,sequence), U(answer_id,competency_id), bkt_version_id, prior, posterior, next, correctness, observed_at |
| learning_paths; learning_path_items; learning_sessions | paths U(enrollment_id, revision); items U(path_id,position), lesson_id, reason_code; sessions(enrollment_id,lesson_id,opened_at,closed_at), I(enrollment_id,opened_at) |
| assessments; assessment_versions; questions; question_versions | assessment(course_id,kind); version U(assessment_id,revision); question(domain_id); versions U(question_id,revision), prompt/options/key/rubric; published revisions immutable |
| assessment_items; question_competencies | items U(assessment_version_id,position), question_version_id, U(assessment_version_id,question_version_id); mapping U(question_version_id,competency_id), validate course applicability |
| attempts; answers | attempts(enrollment_id, assessment_version_id, status, score, timestamps), I(enrollment_id,status); answers U(attempt_id,assessment_item_id), selected_option, correctness; item must belong to attempt revision |
| academic_publications; domain_publications; external_identifiers | publication(type,title,language,issued_at,doi_normalized nullable U); junction U(domain_id,publication_id); external IDs U(provider,provider_record_id), publication_id |
| documents; document_chunks | documents(publication_id, version U as pair, source_url, license, access_level, status, content_hash); chunks U(document_id,ordinal), locator, permitted_text, language; FULLTEXT(permitted_text), rights filter before ranking |
| concepts; concept_relationships; concept_chunks | concepts U(domain_id,slug); edges U(from_id,to_id,edge_type,chunk_id) with required evidence and same-domain endpoints; chunk junction U(concept_id,chunk_id) |
| ai_conversations; ai_messages; ai_citations; ai_response_audits | conversations(enrollment_id); messages U(conversation_id,sequence), role, nullable permitted_body; citations U(message_id,ordinal), chunk_id, locator snapshot; response audits U(message_id), requested/actual provider, policy version, outcome, evidence IDs, latency |
| academic_reviews; audit_logs | reviews(document_id, reviewer_id, decision, reason, timestamp), I(document_id,timestamp); audit(actor_id nullable, action, object_type/id, request_id, safe metadata), I(object_type,object_id,timestamp) |
| research_sync_logs; research_cursors; request_idempotency | sync(provider, started_at, status, counters, error_code), I(provider,started_at); cursors U(provider,feed), cursor, updated_at; idempotency U(actor_id,route,key_digest), request_hash, result_ref, expires_at |

Lifecycle: archive curriculum and immutable evidence instead of deleting referenced revisions. Withdrawal takes effect immediately for search and citation expansion; redact restricted excerpts including stored responses and purge indexes/caches on rights withdrawal, leaving tombstones and permitted audit references. Account erasure removes identifying profile, session and tutor data; delete associated learning data or retain de-identified aggregates only under an approved retention basis. Implement erasure as a bounded, retry-safe dependency-ordered operation with access disabled first. Never cascade deletion from academic source to a student's mastery history. Serialize answer transactions by enrollment, then competency ID; use uniqueness and replay checks before writes. Verify with MySQL integration tests; no migrations executed.
