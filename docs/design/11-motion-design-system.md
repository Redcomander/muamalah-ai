# Lightweight motion

| Event | Duration | Trigger and final state |
|---|---:|---|
| Press/focus | 80–120 ms | Pointer/keyboard; pressed style or visible focus without moving layout |
| Hover/select | 150–200 ms | Pointer/focus or selection; clear non-color-only active label |
| Disclosure, dialog, flashcard | 200–300 ms | Explicit activation; content opens with logical focus and reading order |
| Page | 250–350 ms | Navigation; title focus on new view |
| Node unlock | 350–500 ms | Confirmed server update; locked label becomes available with reason |
| Progress | 400–700 ms | Committed evidence event; latest value and textual delta stay visible |
| Celebration | 600–1000 ms | Optional milestone; one-shot, no flashing or essential content hidden |

Use ease-out on entry, CSS transforms and opacity; use subtle feedback shape and explanatory text on errors. Progress, graph expansion, research reveal, loading and tutor thinking must have equivalent final states without animation. Respect reduced motion, pause offscreen animation and never moderate task completion through a long celebration. Prefer CSS and Vue Transition/TransitionGroup; SVG or lazy Lottie/Rive only for a justified optional asset.
