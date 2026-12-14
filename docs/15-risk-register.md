# Risk register

| Risk | Impact | Mitigation / closure evidence | Owner role |
|---|---|---|---|
| Host lacks runtime or cron capacity | High | Verify real cPanel account, PHP parity, MySQL and bounded queue smoke | Platform |
| Unsupported or misleading academic claims | High | Approved corpus, extractive fallback, reviewer stress tests, citation withdrawal | Academic lead |
| Provider access/terms change | High | Confirm official current terms and limits per connector; disable when uncertain | Research lead |
| Student privacy or cross-course disclosure | High | Policy tests, data minimization, agreed retention and erasure | Security lead |
| BKT miscalibration | High | Provisional markers, held-out calibration, institution approval | Learning lead |
| Stitch access/approval missing | High | Use documented handoff; owner decides visual direction and scope; no UI coding until approval | Product owner |
| Arabic retrieval/RTL gaps | Medium | Test language-aware search and original-text locators; visual/keyboard review | Knowledge and UX leads |
| Queue retries or source withdrawal race | High | Idempotency, atomic writes and live eligibility gates | Backend lead |
| Semantic context extraction requires unavailable backend | Medium | Version manual context map and retry verified local workflow | Architecture |
