# Security policy

| Boundary | Requirement |
|---|---|
| Browser → Laravel | HTTPS, Secure/HttpOnly session, suitable SameSite, CSRF on writes, strict origin, CSP; throttle auth and tutor separately |
| Tenant/course scope | Resolve enrolled/assigned actors on every nested read and write; permissions checked server-side; never trust client role or mastery |
| Import and rendering | Size/type allowlists, storage outside webroot, reject executable content; parse safely in bounded jobs; render citations as text |
| AI and research egress | Fixed provider endpoints, time and size caps; no user-supplied URLs; only private/authenticated Ollama, no publicly exposed endpoint; secrets kept server-side |
| Data handling | Minimize student data, limit reviewer/ops access, redact logs, encrypt backups, exercise restore and erasure; never use real student data for prototype smoke tests |
| Changes and incidents | Audit privilege and governance changes; on disclosure disable affected integration, preserve minimal incident evidence, rotate credentials, assess scope and notify under approved policy |

Set retention, institutional privacy jurisdiction and incident contacts before any real student data. Validate with [security acceptance cases](12-testing-strategy.md).
