# Adaptive learning: Bayesian Knowledge Tracing

The [calculation engine](../backend/app/Modules/Adaptive/BayesianKnowledgeTracing.php) implements the provisional update and starter mastery bands. Its [unit tests](../backend/tests/Unit/BayesianKnowledgeTracingTest.php) verify the two reference vectors, prior carry-forward, threshold boundaries, and invalid inputs. It is connected to a separate course competency check. Ruang Uji remains practice-only.

The internal [evidence ledger](../backend/app/Modules/Adaptive/MasteryEvidenceLedger.php) persists the starter parameter version and all three probabilities per mapped, scored answer. It locks the student enrollment before applying an observation, returns the same event on identical replay, and rejects conflicting replays. The latest event is the current estimate, so estimate and evidence cannot disagree. The first competency check calls the ledger with server-configured mappings and a stable server-owned answer ID. The course path endpoint now recommends the next eligible reading, check, practice activity, or saved result from published lessons and the student's current-revision evidence. Full prerequisite graphs, version administration, and the adaptive path UI remain pending.

For a competency, let p be prior mastery before an eligible observation. Initialize with L0. Let T be the learning transition after observation, G the probability of a correct guess while unmastered, and S the slip probability when mastered.

- Correct: posterior = p(1−S) / [p(1−S)+(1−p)G].
- Incorrect: posterior = pS / [pS+(1−p)(1−G)].
- Next prior: posterior + (1−posterior)T. v0.1 reports this post-transition value and stores all three probabilities.

Provisional defaults: L0=.20, T=.10, G=.20, S=.10. Correct from .20 gives posterior .5294117647 and next .5764705882; incorrect from .20 gives posterior .0303030303 and next .1272727273. Require finite L0/T in [0,1], G/S in (0,1), and G+S<1. No forgetting in v0.1. No random scores or mastery updates from clicks, time spent or tutor use.

Provisional ordered cutoffs: Foundation [0,.40), Developing [.40,.60), Proficient [.60,.85), Mastered [.85,1]. Store strictly increasing thresholds and parameters in immutable versions; change versions prospectively via a competency-specific active pointer. Use existing mastery as next prior across versions; recomputation is an explicit research operation, not silent rewriting. Record assessment revision, item mapping, correctness, event sequence, version and timestamp. Missing observations mean “Belum dinilai”; do not display L0 as measured mastery.

Only server-scored eligible items update mastery once per accepted answer and competency. Serialize within enrollment and persist evidence and state together. Determine eligibility via cycle-free prerequisites and current mastery thresholds. Recommend diagnostic when unobserved, then foundational/review tasks for weaker eligible objectives; prioritize curriculum order and break ties by competency ID. Explain with thresholds and source event, and show prerequisite actions when locked. Calibrate parameter versions and thresholds on appropriate student data before interpreting mastery academically.
