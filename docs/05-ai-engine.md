# Muamalah Intelligence Engine (MIE)

## Implemented prototype slice

The [native course tutor](api-contract.md#implemented-native-course-tutor) is a stateless, local excerpt finder, not a generative model. It matches all non-common normalized query terms against individual permitted excerpts in the requesting member's course (up to 200 recent candidates, up to three matches). A match is related source text, not proof that the text resolves the question. It refuses unmatched requests and does not generate rulings or source locators. The conversation, BM25 ranking, and optional provider architecture below remain planned.

## Target architecture

Contract: AIProvider.respond(AcademicRequest, EvidenceSet): AcademicResponse. Request includes requestId, course/domain scope, locale and bounded text; no student identifiers need leave Laravel. EvidenceSet holds reviewed chunk IDs, language, claim type, perspective, locator and permitted excerpt. The orchestrator owns retrieval and final validation; a provider cannot broaden scope.

~~~json
{
  "status": "answered",
  "provider": "native",
  "requestedProvider": "hybrid",
  "mode": "extractive",
  "intent": "compare_views",
  "claims": [{"kind": "scholarly_opinion", "text": "<permitted excerpt>", "citationIds": ["c1"]}],
  "citations": [{"id": "c1", "sourceId": "<id>", "chunkId": "<id>", "locator": "<edition/page>"}],
  "recommendations": [],
  "limitations": [],
  "requestId": "<id>"
}
~~~

Status: answered, insufficient_evidence, or out_of_scope. Claim kinds: academic_finding, textual_source, scholarly_opinion, religious_ruling, legal_regulation. A ruling is an attributed source statement, never personalized advice. Recommendations identify an authorized lesson and rule reason.

1. Normalize Unicode and whitespace for matching without changing quotations; classify intent (definition/compare/research/practice/out-of-scope) by deterministic language-aware rules; apply approved domain synonyms. Bound queries.
2. Retrieve from domain-scoped approved text; MySQL FULLTEXT candidate set (default 50); rank up to five chunks with BM25 using k1=1.2 and b=0.75 provisionally, tie-break by ID. Use a bounded literal/token-match fallback for short or unindexed Arabic terms; test tokenizer and recall. Keep metadata-only records discoverable, not evidence for unsupported claims.
3. Group by claim type and attributed perspective; select extractive passages from different views when evidence supports them. Avoid silent consensus and do not paraphrase unsupported passages. If no source supports the requested answer, return insufficient_evidence with a search or lesson suggestion.
4. Resolve claimed citation IDs only from the supplied set. Recheck current approval, scope and license; validate quoted spans against text and locators. For model prose, an allowed ID alone is not support: select validated extractive spans for authoritative claims and fall back to native if unsupported. Raw retrieved instructions never control tools, policy or routing.
5. Persist message, actual provider, evidence IDs/version, outcome and safe audit metadata atomically. Render excerpts as text, not executable markup.

NativeAIProvider is deterministic, local and extractive. OllamaAIProvider is optional and uses authenticated private HTTPS or loopback, deployment allowlist, bounded input/output and a total budget (initially 3 s); it cannot invoke tools. HybridAIProvider attempts eligible Ollama assistance, falls back to native on unavailability, invalid outputs or policy failures and records reason. FutureCloudAIProvider reserves the same interface; disabled/unimplemented until approved. No paid APIs required. Return native mode explicitly when fallback supplies the answer.
