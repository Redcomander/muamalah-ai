# Academic knowledge governance

## Reference hierarchy for Fiqih Muamalah

1. **Sumber Hukum (Rujukan Normatif) — primary.** Use verified normative sources as the basis for normative claims. Show the exact locator and distinguish the source text from its translation or interpretation.
2. **Jenis Referensi Kepustakaan (Bahan Kajian) — secondary.** Use scholarship, commentaries, research reports, and teaching materials to explain interpretations, compare perspectives, or support empirical claims. Do not present them as a substitute for a normative source. Cite a scholar's interpretation as that scholar's view, even when it quotes a primary source.

Keep this hierarchy distinct from publication type, access rights, and translation status. For example, the World Bank report in the local registry is Bahan Kajian, not a source of fiqh rulings. When primary evidence is missing, Tutor and assessment drafts must not present a normative conclusion as verified; they may describe the secondary material with clear attribution and state the limitation.

New staged records require `reference_tier`: `primary_normative` or `secondary_study`. Existing records without a classification remain unclassified until reviewed; they are not eligible for primary-only retrieval. The current native Tutor extracts passages and does not infer normative conclusions. Its explicit primary-only retrieval mode does not promote secondary sources or treat a lexical match as a verified ruling.

## Local operator workflow

The authenticated review API is disabled for all accounts unless `reference_review.reviewers` explicitly maps a course slug to appointed lecturer account IDs. Membership and role are checked on each request. The actor is recorded from the session as `account:<id>`; the CLI reserves this prefix for authenticated review. Appointment is not academic approval of any source. Do not appoint real reviewers or publish candidate sources without the relevant authorization.

Apply the reference review migration to the local database before reviewing records. The commands are for trusted shell operators; the reviewer value is a recorded operator identifier, not an authenticated web account.

1. Run `php artisan references:stage <course> <record.json>`. Supply `slug`, `version`, `title`, `attribution`, `source_type`, `rights_note`, `provenance`, and `access_level`. For `excerpt` access also supply `locator` and the exact permitted `excerpt`; for `metadata_only` omit the excerpt. Staged records are invisible to course members.
2. After checking provenance and display rights, run `php artisan references:review <course> <slug> <version> publish --reviewer=<id> --reason="<review rationale>"`.
3. To remove a version from new lookups and Tutor results, run the same review command with `withdraw` and the reason. A withdrawn version cannot be republished. Stage a new version for corrections or changed rights.

This slice records publication and withdrawal attribution on each version. It does not automatically verify academic sources or licenses, fetch external records, or provide a reviewer dashboard.

For an excerpt whose rights permit translation, the staging record may include `excerpt_id`: a checked Indonesian rendering of the exact excerpt, not a summary. The interface displays it automatically while preserving the original. The native Tutor can match search terms in either language. Do not supply this field for metadata-only records.

For eligible foreign excerpts without a reviewed translation, a staging operator may set `machine_translation_language` (for example `en`) after confirming translation rights. To enable the fallback, run a local Ollama instance with cloud features disabled (`OLLAMA_NO_CLOUD=1`, set on the Ollama process) and set `REFERENCE_TRANSLATION_MODEL` in Laravel to the installed local model and tag. Model calls only go to the fixed loopback [Ollama generate endpoint](https://docs.ollama.com/api/generate), with no excerpts sent from the list or Tutor query endpoints. The generated translation is optional, is not stored or used as evidence, and is labeled unreviewed on citation open. The original stays available if the model is not configured, unavailable, or returns an incomplete response.

### First local catalogue records

Two references were checked against publisher-hosted copies and published as metadata only for Dasar Fiqh Muamalah in the local SQLite preview:

- `global-report-islamic-finance/2016`: World Bank and Islamic Development Bank Group, [Global Report on Islamic Finance](https://openknowledge.worldbank.org/bitstream/handle/10986/25738/9781464809262.pdf#page=6), DOI 10.1596/978-1-4648-0926-2. The publisher lists CC BY 3.0 IGO; this entry still contains no excerpt.
- `islamic-finance-marketing-experiment/2021`: Dean Karlan, Adam Osman, and Nour Shammout, [Increasing Financial Inclusion in the Muslim World](https://openknowledge.worldbank.org/server/api/core/bitstreams/7c8cd17d-3c87-4fb6-9914-efdc66941819/content#page=1), *The World Bank Economic Review* 35(2), 376–397, DOI 10.1093/wber/lhaa010. No abstract or full text was stored.

Search for `Islamic Finance` and select **Metadata saja** to inspect both entries. These two versions support discovery, not Tutor quotations, and are not a full academic corpus.

The same report also has a separately reviewed `global-report-islamic-finance/2016-foreword-xi` entry. It contains a short exact passage from the [foreword, printed page xi](https://openknowledge.worldbank.org/bitstream/handle/10986/25738/9781464809262.pdf#page=13), under the [publisher's CC BY 3.0 IGO terms](https://openknowledge.worldbank.org/bitstream/handle/10986/25738/9781464809262.pdf#page=6). The existing 2016 metadata entry is unchanged. In the local Tutor, ask `risk sharing` and open the citation to inspect the attribution, locator, and rights note. The passage is an attributed policy perspective, not a fatwa or a finding about the effects of a particular contract.

Registry types: Quran, hadith, classical literature, academic journal, conference paper, thesis/dissertation, fatwa, regulation, industry standard, lecturer-authored material. Classify source and claims distinctly; preserve Arabic quotation unchanged. Quran locators: surah/ayah and translation attribution; hadith: collection, edition, number and attributed grading; classical: author, title, edition/volume/page; academic: verified DOI if present or stable source and page; fatwa/regulation: issuer, identifier, jurisdiction, date and current/superseded status.

Lifecycle: staged → review → published → withdrawn; new version requires review, including scholarly context. Record source URL, provider/external ID, retrieval timestamp, publisher/issuer, language, version/hash, attribution, terms evidence, license, permitted actions and reviewer. On ambiguity restrict to authorized metadata or quarantine. Do not substitute a compatible-looking edition or expand an unknown DOI.

Metadata-only: no abstract or stored body. Abstract-only: only when storage, indexing and display rights are independently confirmed. Full-text: verify storage, analysis, excerpts and redistribution separately; public availability is not permission. Reviewer verifies literal quotes, source status and relevant differences of scholarly opinion. Cite the retrieved passage; do not claim retrieved evidence supports personalized religious advice. Support withdrawal and correction with a record of who changed eligibility and why. Limit logs to necessary pseudonymous IDs and audit metadata; students never see other students' questions.
