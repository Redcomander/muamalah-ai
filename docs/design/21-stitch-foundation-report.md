# Stitch Interactive Design Foundation — review checkpoint

## Outcome

Updated the active design plan from the owner's pasted brief. Muamalah AI remains independent. Existing Vue/Laravel work and the original Figma records are preserved. No application code, migrations or deployment changed.

The private [Muamalah AI Stitch project](https://stitch.withgoogle.com/projects/8818818675574328294) contains six verified design screens, one dashboard and one learning journey for each direction. The [manifest](../../design/stitch-manifest.json) records their actual resource IDs, screenshot and HTML references, and the imported provisional design system. The first designs were generated from direction-specific prompts before the shared DESIGN.md system was applied. They are exploration, not specification conformance.

| Direction | Review takeaway |
|---|---|
| A — Academic Premium | Strong editorial hierarchy and marginal evidence layout; the journey feels most like a structured folio. |
| B — Interactive Learning Adventure | Clearest branching and selected/locked states; strongest base for active learning. |
| C — Intelligent Academic Workspace | Strongest connection between a selected module, next action, AI assistance and evidence inspection. |

Recommend **B for navigation/progression, C for evidence and AI, A for reading typography**. Review the six screens in the project before accepting or changing that direction.

## Verification and pending items

- Stitch authenticated project creation, screen generation, screen listing, screenshot retrieval, DESIGN.md upload and design-system creation succeeded. Official SDK and skills repositories were verified as available upstream; no local install, numeric MCP build or Canvas prototype wiring was verified.
- Journey screenshots were visually inspected. Stitch returned 2560px-wide desktop renders although the prompt asked for a 1440px design baseline. Mobile, dark, keyboard and contrast behavior are not validated.
- Stitch added academic quotations, references, and example progress in some renders despite the mock-data instruction. They are **unverified generated content**, not source material or real mastery. Remove or replace with approved samples before a design enters implementation. Reduce duplicated desktop navigation and verify contrast and focus at target widths.
- HTML and screenshot resources are recorded; no approved export was imported into the product. The [motion](11-motion-design-system.md), [gamification](12-gamification-system.md), [companion](13-ai-companion.md) and [simulation](16-simulation-laboratory.md) specs are drafts, not implemented or animated Stitch components.
- Owner approval is required for direction and then scoped implementation. Responsive variants, connected prototypes, core production screen batches and Vue mapping are pending. Graphify context is documented manually; refresh is deferred until approval and a verified semantic backend.

## Repository changes

[DESIGN.md](../../DESIGN.md), [AGENTS.md](../../AGENTS.md), [Stitch workflow](04-stitch-workflow.md), [developer handoff](09-developer-handoff.md), [approval gate](19-design-approval.md), [integration status](20-stitch-integration.md), [manifest](../../design/stitch-manifest.json), [motion tokens](../../design/motion-tokens.json), [component registry](../../design/component-registry.json) and [screen prompts](../../design/screen-prompts/) are the entry points. ADR-012–014 cover interactions, motion and Stitch; ADR-011 remains as a superseded historical record.
