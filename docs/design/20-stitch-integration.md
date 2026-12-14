# Stitch integration status

Authenticated Stitch MCP listed and created a private project. The connected tools expose project/screen creation, retrieval, edit and variants, DESIGN.md upload, design systems and file download. The exposed toolset does not report a numeric server build; do not infer a version. The [SDK](https://github.com/google-labs-code/stitch-sdk), [agent skills](https://github.com/google-labs-code/stitch-skills) and [DESIGN.md specification](https://github.com/google-labs-code/design.md) are available upstream; no new global install was required. Playwright browser bridge is available; Graphify wrapper was verified earlier but semantic extraction lacks its client dependency. Refresh approved docs only after the gate.

Generated HTML is an untrusted design reference. Native interactive prototype wiring or animation export has not been verified. See [motion](11-motion-design-system.md) and [manifest](../../design/stitch-manifest.json).
