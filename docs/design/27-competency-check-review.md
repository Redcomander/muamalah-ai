# I — Cek Kompetensi review

**Scope:** Lesson entry, competency assessment, and private evidence result. Review the I screens in the [private Stitch project](https://stitch.withgoogle.com/projects/8818818675574328294). The mockups use fictional examples; the owner-approved competency check is implemented in Vue.

## Design direction

Use the familiar Ruang Uji alignment, radio controls and ceramic step markers without reusing its practice framing. The entry beside Mulai latihan is Cek Kompetensi; Kelas remains active. Cek Kompetensi records provisional evidence rather than a grade. Keep the scored result readable as two evidence rows, with the observed skill and outcome, not a dashboard or progress gauge.

## Interaction contract

- Before reading completion, explain the prerequisite and link back to the lesson. After unlocking, show one question at a time; native radio controls retain selections when navigating back. Explain the one-submission-per-version rule before sending.
- Submit the entire answer set once with a stable submission ID. Preserve selections and the same ID if the result is uncertain. An identical replay recovers the saved result. On conflict, re-read the endpoint and show the saved result if another tab already submitted; otherwise explain that the check changed and reload.
- On return to the page, render completedResult directly; do not assume the questions will also be returned. Results show score, per-item explanations, and competency labels with localized bands (Dasar, Berkembang, Cakap, Dikuasai). Do not show raw probabilities as grades or provide a retake button.
- Test authorization, lock states, back navigation, submit and reload recovery, responsive layout, keyboard focus and reduced motion. Preserve existing practice routes and scoring.

[API contract](../api-contract.md#implemented-competency-check)
