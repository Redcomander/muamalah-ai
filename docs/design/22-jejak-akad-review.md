# Jejak Akad - path-first review

**Status:** C + D blend approved for Learning Path only. The owner chose D for the winding trail and C for the contextual study panel.

Start the learning view directly on the current unit. A single continuous curved trail, not stacked course cards, connects compact ceramic-inspired diamond stations. A large current station and one contextual **Mulai** action make the next step obvious. Two previous stops give a sense of movement; practice and locked stops show what comes next. Keep the palette emerald, sage and ivory with a few brass details, an original geometric identity and restrained typography. No copied mascot, proprietary assets, replica navigation, hearts or leaderboards.

## Interaction under review

- Select a completed stop to see **Ulangi**. Select the current stop to show a short objective and **Mulai**. On wide displays the callout sits beside its node; mobile expands it inline below the active node.
- Select a locked stop to show the prerequisite, not an enabled action. A practice node previews the exercise and its expected duration.
- Opening a callout changes its own state, not the entire page. Prefer a short 180-240 ms disclosure; show the new active stop only after the server confirms completion. Respect reduced motion.
- Mobile must be usable with a plain ordered-list equivalent for keyboard and screen readers; map paths are decorative. Announce the node name, availability and action without relying on color.

## Review questions

Is the trail visible and recognizable without reading paragraphs? Is the current step obvious at first glance? Would tapping a node feel like entering a short activity rather than selecting a module in a catalog? No live interactions or mastery data are implied by a generated mockup.

## Stitch renders

Both desktop and mobile designs were generated and inspected in the [private Stitch project](https://stitch.withgoogle.com/projects/8818818675574328294). Verified screen and export resources are listed in the [manifest](../../design/stitch-manifest.json). Desktop renders a side callout and mobile renders the action inline. Before implementation, keep the connector behind the nodes but away from text, improve muted labels where contrast requires it, tighten desktop spacing, and remove unused header/navigation controls. These are visual mockups; node interaction and transition are not yet wired.

## Approved blend and implementation

The [LearningTrail component](../../frontend/src/LearningTrail.vue) keeps the original ceramic-inspired path in the foreground and shows a single context panel for the selected stop. Desktop places it alongside the station and mobile expands it inline. The first two stops use Laravel's saved diagnostic and recommendation; later activities explain unavailability. The app does not claim completion for the lesson or show unsupported AI/evidence actions. No other screens were approved under this update.
