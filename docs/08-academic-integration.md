# Academic integrations

No connectors are implemented. The official references below were reachable and their policy pages were reviewed. Published limits do not establish account-specific entitlements or quota. Before enabling a connector, test authorized access with the intended deployment identity, record observed quotas/429 rules and verify field-level storage/display rights. Do not scrape restricted sources or rehost linked full text.

| Integration | Official reference | Proposed contract scope / verification |
|---|---|---|
| OpenAlex | https://docs.openalex.org/ | Works metadata and identifiers; verify API-key requirements, daily credit model and terms; do not interpret an OA flag as a text license |
| Crossref | https://www.crossref.org/documentation/retrieve-metadata/rest-api/ | DOI metadata and update cursors; verify polite identification, current limits and licenses (including abstracts) |
| DOAJ | https://doaj.org/api/ | Journal/article discovery; verify public search authentication, current paging/caps and metadata rights separately from article rights |
| Semantic Scholar | https://www.semanticscholar.org/product/api | Graph discovery and external IDs; verify key, eligible endpoints, rate limits and reuse terms |
| Manual import | [Governance](07-knowledge-governance.md) | Authorized upload with contributor, provenance, license declaration, size/type controls and reviewer approval |

## Verified policy notes

- OpenAlex: [authentication and limits](https://docs.openalex.org/how-to-use-the-api/rate-limits-and-authentication) describes a free account key, higher daily budget and endpoint-specific requirements. It identifies OpenAlex data as CC0; this does not cover linked third-party full text. Validate current cost/budget for selected endpoints and do not enable paid overage.
- Crossref: [authentication and limits](https://www.crossref.org/documentation/retrieve-metadata/rest-api/access-and-authentication/) describes public and polite access using contact identification, with a separate paid key tier. The documented public single-DOI limit is 5 requests/second with concurrency 1; endpoints/pools differ, so respect returned limit headers. [Metadata policy](https://www.crossref.org/documentation/retrieve-metadata/) distinguishes reusable bibliographic facts and Crossref-generated CC0 data from copyrighted deposited abstracts.
- DOAJ: [API documentation](https://doaj.org/api/) describes authenticated account operations, and the [FAQ](https://doaj.org/docs/faq/) documents a CC0 waiver for article metadata, not a blanket license for linked articles. Use only public search for the prototype; public-search numeric limits and intended endpoint parameters still need confirmation. Treat 429 as backpressure.
- Semantic Scholar: [API overview](https://www.semanticscholar.org/product/api) publishes a shared anonymous limit (1,000 requests/second across all anonymous users, possibly further throttled), a 1 request/second introductory key limit, and key-required endpoints. [API terms](https://www.semanticscholar.org/product/api/license) distinguish API access from licenses accompanying data (including CC BY-NC/ODC-BY) and separate third-party rights; keep disabled until use is approved.

## Connector contract

ResearchConnector.search(query, cursor, maxItems): CandidatePage; ResearchConnector.sync(cursor, maxItems): CandidatePage; page has normalized candidates, opaque next cursor, observedAt, and provider status. Candidate has provider ID, title, type, language, optional DOI/year/abstract URL and access/rights evidence. Import staged metadata only by default. Normalize DOI and deduplicate by DOI or provider ID; never merge uncertain matches without review. Poll bounded pages, honor Retry-After, persist cursor only after ingest transaction, record outcome without credentials, and suspend on repeated auth or rights failures. User search queries local reviewed index and exposes freshness without blocking on a connector.
