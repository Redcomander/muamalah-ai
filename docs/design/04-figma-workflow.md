# Figma workflow (historical)

Preserved for Review 01. For new scope, use the [Stitch workflow](04-stitch-workflow.md).

1. Obtain an editable Figma project, confirm organization sharing rules and invite approved designers. Confirm the integration supports writing, not just reading; a designer may build manually. Figcraft is optional, only after verifying identity, capabilities, permissions, license and data handling; do not upload private or restricted material.
2. Create pages: Foundations, Components, P0 Screens, P1 Screens, Flows and Handoff. Name frames Sxx / state / viewport / theme. Bind semantic variables with light/dark modes; use Auto Layout, variants and component properties. Link J01–J09 via interactive triggers; test with keyboard and responsive variants.
3. Record only verified accessible file, frame and component references in [manifest](../../design/figma-manifest.json), alongside signed-off revision and scope. Keep unverified references pending; internal IDs are not URLs.
4. Owner verifies visual consistency, complete journeys, responsive behavior, accessibility, reuse, academic usability, bundle/rendering suitability and feasible Vue mapping. Record approval date, reviewer, Figma revision and exceptions. Gate only affected frontend scope. Repeat for material changes and refresh context after approvals.

For the subsequently created historical design, see [Review 01](11-figma-review-01.md).
