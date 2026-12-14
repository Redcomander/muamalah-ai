# J — Meja Telaah Sumber

**Owner approved; implemented in Vue:** [Muamalah AI project](https://stitch.withgoogle.com/projects/8818818675574328294), screen `projects/8818818675574328294/screens/c696fe64319f4b67881225887df35f3d`. Private screenshot and HTML resources are design references, not live flows.

Before implementation, remove prototype notes from the interface, use neutral fictional sample copy rather than a normative statement, and display the API's actual access behavior (404 for inaccessible resources, 401 for signed-out users). Tier filtering and a separate version-history view are design proposals, not implemented API capabilities.

**Scope:** appointed lecturers review one exact source version for a course; this does not redesign student Tutor or Research Explorer.

- **Queue:** Menunggu, Terbit, and Ditarik. Show title, version, and source classification. Unknown classification is not secondary. Keep the selection and queue visually distinct.
- **Inspection:** Show provenance, rights, locator, category and authority scope before the decision. Separate original excerpt and Indonesian translation. Withdrawn versions use a metadata-only notice.
- **Decision:** Require a reason and explicit confirmation. Do not publish on selection or automatically retry a conflict. On 409, reload the version state before another decision.
- **Layout:** Editorial review desk, with a ruled queue, continuous reading area and narrow action margin. On small screens, open detail from the queue and stack evidence before actions. Retain visible focus and usable targets.

The paginated reviewer queue, private version detail and review transitions are wired in [SourceReview.vue](../../frontend/src/SourceReview.vue). Browser verification used live access denial and simulated publication. Student-facing withdrawal presentation is outside this scope.
