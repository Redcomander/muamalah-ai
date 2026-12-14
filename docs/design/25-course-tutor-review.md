# G — Catatan Sumber: AI Tutor and citation review

**Scope:** S09 AI Tutor and S10 citation detail for an assigned course. Owner-approved and implemented in Vue. Research Explorer and model-assisted responses are separate scopes.

**Review:** Open the [private Stitch project](https://stitch.withgoogle.com/projects/8818818675574328294) and look for the G screens. They are static visual references for the live Vue implementation. The existing course, quiz, and Learning Path interfaces are unchanged.

## Design direction

Treat the result as an editorial reading spread, not a chat transcript: a short composer and a readable excerpt at left; a thin-rule evidence margin at right. On mobile, the citation opens a labeled sheet without losing the question or the answer behind it. Keep Beranda, Kelas (active), and Learning Path in the app shell; enter Tutor from the course, not an unscoped global tab.

| State | What the student sees |
|---|---|
| Ready / loading | Labeled question field and Cari kutipan. Submit a trimmed 1–500-character question; keep the field and make progress visible while waiting. |
| Matched | Kutipan terkait, with Native · Kutipan langsung. Display the exact excerpt and a citation control beside it. Call the original practice note what it is—not a scholarly source, generated conclusion, or fatwa. |
| Citation open | Title, attribution, locator, version, provenance, access level and permitted excerpt. Fetch the current detail on open. If access changed or the source was withdrawn, show source unavailable and remove the affected excerpt from the current view; never substitute cached text. |
| Insufficient evidence | Bukti belum cukup; no claim or citation. Keep the submitted question editable so the student can try terms from the lesson. |
| Request fails | Keep the question; show an inline retry or access status. Don't present transport failure as insufficient evidence. |

## Implementation and acceptance

- Use the [native Tutor contract](../api-contract.md#implemented-native-course-tutor): POST the question and GET the same-origin versioned reference detail. Render excerpts as text, never markup. Do not imply conversation history, AI-generated prose, or persistent chat.
- Ignore stale responses when changing course or starting a newer request. Allow citation inspection without losing draft input. Restore focus to the citation control on close. On mobile, support Escape and a visible close action, with dialog focus contained while open.
- Check 320, 390, 768, and 1440 px, both themes, keyboard use, visible focus, and reduced motion. Make content reachable without hover and show evidence status in text, not color alone.
- Run a signed-in lesson-to-Tutor browser test for matching, no evidence, failed request recovery, and withdrawal after an answer but before source inspection. The backend test suite already covers the API and course/rights boundaries; the browser checks verify the integrated Tutor flow.
