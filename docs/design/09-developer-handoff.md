# Developer handoff

| Deliverable | Location / status |
|---|---|
| Verified Stitch project, screens and approvals | [Manifest](../../design/stitch-manifest.json); owner approval pending |
| Semantic variables | [Tokens](../../design/tokens.json); proposed |
| Frames and prototype connections | [Inventory](03-screen-inventory.md) and [journeys](02-user-journeys.md); build in Stitch |
| Components and implementations | [Mapping](05-component-mapping.md); Vue names are planned |
| Data and modules | [API](../api-contract.md), [boundaries](../03-domain-architecture.md) |
| Responsive/accessibility/QA | [Responsive](06-responsive-design.md), [accessibility](08-accessibility.md), [visual checks](10-visual-testing.md) |

Asset inventory: existing Lucide named icons (check license/version when pinned); fonts from authorized distribution with license files; original subtle geometric SVG ornament (not yet produced), decorative and hidden to assistive tech. No approved images or exports; optional research cover images require rights. Export SVG only for appropriate vectors; never whole screens. Prefer CSS Grid/Flexbox and semantic HTML; no screenshot-matched absolute layout. Include role, source rights, feedback states and intended API linkage on every approved frame. Handoff acceptance: verified references resolve, documented interactions are connected, design uses shared variables and components, deliberate visual deviations are reviewed.
