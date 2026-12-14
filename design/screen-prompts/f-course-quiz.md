# F - Course Quiz (pending Stitch review)

Generate an original course-quiz view and its scored feedback state for Muamalah AI, desktop 1440px and mobile 390px. Follow the existing C+D design and [DESIGN.md](../../DESIGN.md): warm ivory, Lora heading, emerald actions, flat editorial layout and a borderless margin note. Keep Beranda, Kelas and Learning Path navigation; mobile uses the existing bottom navigation. Avoid accent-strip cards, gradients, fake badges and extra metrics.

One short example: Mengenali unsur akad. Before eligibility, show a single link to the lesson and explain that it must be marked read. Once unlocked, show two labeled radio groups, a completion count only if based on selected answers, and one Konfirmasi jawaban action disabled until both questions are answered. After submission, show a server-confirmed score and textual correct/incorrect feedback with short explanations. Include retryable failure and back-to-lesson states. Never show correct answers before submission, and do not depict scores as mastery or grades. Use only synthetic content.

This prompt is the manual fallback: open the [existing Stitch project](https://stitch.withgoogle.com/projects/8818818675574328294), generate the named views, then record actual returned references for scoped review. Three views were generated; see the [review](../../docs/design/24-course-quiz-review.md).
