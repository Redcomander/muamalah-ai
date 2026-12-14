# H — Research Explorer review

**Scope:** S11 course-scoped discovery and reuse of S10 source detail. Owner-approved and implemented in Vue. Review the H screens in the [private Stitch project](https://stitch.withgoogle.com/projects/8818818675574328294). All mock records are fictional.

## Design direction

Use a library index rather than a feed: align search and filters above flat, ruled source rows, give titles the strongest visual weight, and place access status on the same baseline. On mobile, stack controls and let source detail occupy the available width. Keep Kelas active and preserve a clear return path to the class. Use existing Muamalah typography and theme tokens.

## Interaction contract

- Enter from the course. Use a labeled search field (title or attribution), source type and access filters, and a Cari sumber button. No global search or excerpt-text matching. Show only supported filters; do not infer external URLs, licenses, dates, or verification from the mockups.
- Apply search and filters via the [reference API](../api-contract.md#implemented-course-reference-registry). Reset the cursor when search changes. Show Muat lagi only when the current response has a next cursor, sending the same committed filters; ignore stale responses.
- Each row shows title, attribution, type and access as text. Open the selected slug and version through the existing source-detail endpoint, and show only the excerpt returned by that endpoint. For metadata-only sources, show an explicit no-excerpt message. For withdrawn or inaccessible versions, show an unavailable state without reusing a cached excerpt.
- Distinguish no results from failed requests. Preserve applied filters and list position when closing source detail; return keyboard focus to the triggering row. Keep list results metadata-only.
- Verify matching and empty searches, combined filters, pagination, mobile layout, keyboard focus, and changed source rights in a signed-in browser after implementation.
