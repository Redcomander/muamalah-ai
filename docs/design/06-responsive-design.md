# Responsive behavior

| Frame | Behavior |
|---|---|
| 1440 desktop | 240px sidebar, central fluid content, contextual evidence rail up to 360px; reading measure ~68 characters |
| 1280 laptop | 216px sidebar, central column; evidence rail only if central reading column remains ≥560px, otherwise overlay |
| 768 tablet | 64px rail with labels on focus and accessible names; details in modal drawer; two columns only where content fits |
| 390 mobile | Header and modal navigation; single column, source panel as full-width modal, quiz actions stack; roster becomes labeled rows |

Use mobile below 768, tablet from 768 to 1279, laptop from 1280 to 1439, desktop at 1440+. Test down to 320 CSS px and at 200% text zoom. Keep action UI accessible with software keyboard visible and safe areas. Restrict horizontal scroll to genuinely two-dimensional regions with a readable alternative. Use logical properties; Arabic sections get lang=ar and dir=rtl without flipping shell. Retain original English titles with lang=en.

## Stitch exploration shell

For new designs, include collapsible navigation on desktop, adaptive tablet navigation and labeled student bottom navigation on mobile. Keep admin/lecturer controls scoped; don't squeeze a desktop grid into mobile. Place research detail and AI citations in responsive drawers with explicit close and focus return. Test both themes and localized RTL blocks without flipping the entire Indonesian?English shell.
