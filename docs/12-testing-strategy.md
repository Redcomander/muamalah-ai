# Prototype acceptance tests

| ID | Trace | Pass condition |
|---|---|---|
| AT-01 | PR-01 | Registration cannot grant roles; CSRF failure denied; enrollment scopes pages and API |
| AT-02 | PR-02 | Exact BKT correct/incorrect vectors and cutoff boundaries; concurrent repeats produce one event; rejected answer leaves no partial write; prerequisite cycle rejected |
| AT-03 | PR-03 | Native returns actual citations with model/API offline; injection text cannot control routing; withdrawal/redaction and invented locator fail closed; disputed perspectives attributed |
| AT-04 | PR-04 | Local search responds offline; rights filter blocks bodies; paginated sync resumes on last committed cursor and handles 429 without duplicate records |
| AT-05 | PR-05 | Assigned lecturer sees only own course; unrelated nested IDs denied; event timeline includes revision and parameters |
| AT-06 | PR-06 | Metadata-only upload cannot expose text; unapproved sources not ranked; admins cannot change provider URL via UI |
| AT-07 | PR-07 | Approved journeys, responsive frames, focus, reduced motion, contrast and local RTL meet [visual plan](design/10-visual-testing.md) |
| AT-08 | PR-02, PR-03 | A second domain uses shared engines without code branches or evidence leakage |
| AT-09 | PR-01–PR-06 | Run deployed same-origin smoke flow with cron limits and no external dependencies; restore a synthetic backup |

Unit-test BKT and validators; contract-test connector/provider fixtures; use MySQL integration for FULLTEXT/FKs/locking; use browser E2E only after approved design and implementation. These cases are specifications, not test results.
