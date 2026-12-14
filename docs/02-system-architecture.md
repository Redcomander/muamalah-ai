# System architecture

Laravel 12 on PHP ≥8.3 (verify host/CLI parity), Sanctum, MySQL 8.x target, Apache HTTPS and Vite-built Vue 3/TypeScript with Router, Pinia, Tailwind, shadcn-vue and Lucide. Pin exact compatible versions in Phase 1. A same-origin static SPA and Laravel REST API minimize cookie/CORS complexity.

~~~mermaid
flowchart LR
  Browser --> Apache
  Apache --> SPA[Static Vue SPA]
  Apache --> API[Laravel REST and Sanctum]
  API --> DB[(MySQL: domain data and queue)]
  Cron --> Worker[Bounded Laravel worker]
  Worker --> DB
  Worker -. optional .-> Sources[Academic APIs]
  API -. optional private route .-> Ollama
~~~

Request path: auth → policy → module use case → transaction → response. Queue jobs have unique work keys, bounded retries and finite runtime; defer outbound research to cron. Do not require Docker, GPU, Redis, PostgreSQL, Python daemon, Kubernetes, vector database, root or paid LLM. Native retrieval uses local reviewed data and remains usable offline. Keep the SPA build offline from hosting and place Laravel internals outside the document root. See [deployment](11-deployment-cpanel.md).
