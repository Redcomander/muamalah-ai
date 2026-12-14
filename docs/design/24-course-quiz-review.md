# F2 - Ruang Uji review

**Status:** Owner approved F2; implemented in Vue. The original F views are preserved as history; current F2 desktop, mobile, and debrief views are in [Stitch](https://stitch.withgoogle.com/projects/8818818675574328294). Verified resources are in the [manifest](../../design/stitch-manifest.json).

[Ruang Uji interactive preview](../../design/exports/ruang-uji-preview.html) runs in a browser with synthetic local interactions only. It does not call Laravel, persist attempts, or change production code.

Borrow the single-question rhythm from [Kahoot](https://support.kahoot.com/hc/en-us/articles/43381734820627-Kahoot-question-types-videos) and explanatory feedback from [Wayground](https://help.wayground.com/support/solutions/articles/158000404934-ai-powered-answer-explanations-for-incorrect-answers). The ceramic progress markers belong to Muamalah's Jejak Akad identity. No borrowed assets, countdown, leaderboard or scoring pressure.

## Interaction contract

- Before reading completion, show a link back to the lesson, not questions. In the quiz, show one question at a time. Use native radio controls with visible selection and keep answers when moving back. Do not enable Next or Check without a selection.
- At the last step submit the complete answer set once to Laravel. Do not show correctness until server acknowledgement. On a failed request keep choices and the same submission UUID for retry; offer a reload if the revision changed.
- Debrief shows practice score, per-question status and explanation, then Retry or Back to lesson. It is not mastery, a grade, or a citation-backed answer.
- Use 180ms purposeful transitions with a reduced-motion equivalent; after a step change focus the new question heading. Keep current navigation and do not implement generated placeholder actions. Use approved production typography and live question text rather than copying Stitch's mockup content.

Preview checks: selection gate, back preserves selection, mixed-result debrief, retry reset, and no horizontal overflow at 320, 390, 768, 1440px in both themes. Live browser verification: lesson entry, persistent answer choices across steps, mixed-result explanations, fresh retry, and exact replay after a lost response. The practice score does not affect class grades or mastery.
