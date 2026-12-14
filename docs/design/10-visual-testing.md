# Visual testing plan

After implementation, use a pinned Playwright browser with licensed fonts loaded and deterministic synthetic fixtures. Capture S05, S08, S09/S10 and S12 at 1440, 1280, 768, 390; capture other P0 screens at desktop and mobile plus their representative intermediate states. Test each light/dark theme with loading, empty, error and success coverage appropriate to the view. Compare to approved Stitch revision and review proposed baseline changes with design owner.

Check keyboard navigation with visible focus, no obscured actions, dialog restore, RTL line order, chart text alternative, 200% zoom and 320px reflow. Verify late fonts/results do not displace actions and guard against layout shifts. Mask only genuinely dynamic text in snapshots, log unexpected shifts and record approved deviations with reason and revision. Playwright browser bridge is not proof that a project screenshot runner is installed.

## Stitch baselines

Once approved exports exist, Playwright should compare stable screenshots at 1440, 1280, 768 and 390 px in both themes, with deterministic synthetic data and reduced motion. Verify keyboard-only assessment, skill unlock and accessible alternative, Arabic blocks, reward toggle, and tutor/provider offline fallback as separate interaction tests. Record intentional deviations rather than comparing generated HTML byte-for-byte.
